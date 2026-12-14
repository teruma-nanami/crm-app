<?php

namespace Tests\Feature\Department;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Tests\Feature\Auth\AuthTestCase;

class DepartmentTest extends AuthTestCase
{
    // TC-018
    public function test_管理者が部署を作成し名前を変更できる(): void
    {
        $this->actingAs($this->createUser());

        $id = $this->postJson('/api/departments', ['name' => '営業1部'])
            ->assertCreated()
            ->assertJsonPath('data.name', '営業1部')
            ->assertJsonPath('data.lock_version', 0)
            ->json('data.id');

        $this->putJson("/api/departments/{$id}", ['name' => '第一営業部', 'lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.name', '第一営業部')
            ->assertJsonPath('data.lock_version', 1);
    }

    // TC-019
    public function test_既存と同じ名前の部署は作成も変更もできない(): void
    {
        $this->actingAs($this->createUser());
        Department::query()->create(['name' => '営業1部']);
        $other = Department::query()->create(['name' => '営業2部']);

        $this->postJson('/api/departments', ['name' => '営業1部'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
        $this->putJson("/api/departments/{$other->id}", ['name' => '営業1部', 'lock_version' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
        // 自分の名前のままの更新は通る
        $this->putJson("/api/departments/{$other->id}", ['name' => '営業2部', 'lock_version' => 0])->assertOk();
    }

    public function test_部署名は必須で50文字までになる(): void
    {
        $this->actingAs($this->createUser());

        $this->postJson('/api/departments', ['name' => ''])->assertJsonValidationErrors('name');
        $this->postJson('/api/departments', ['name' => str_repeat('あ', 51)])->assertJsonValidationErrors('name');
        $this->postJson('/api/departments', ['name' => str_repeat('あ', 50)])->assertCreated();
    }

    // TC-020
    public function test_所属ユーザーがいる部署は削除できない(): void
    {
        $this->actingAs($this->createUser());
        $department = Department::query()->create(['name' => '営業1部']);
        User::factory()->create(['department_id' => $department->id]);

        $this->deleteJson("/api/departments/{$department->id}")
            ->assertStatus(422)
            ->assertJsonPath('message', '所属ユーザーがいる部署は削除できません');

        $this->assertDatabaseHas('departments', ['id' => $department->id]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    // TC-021
    public function test_所属ユーザーがいない部署は削除できる(): void
    {
        $this->actingAs($this->createUser());
        $department = Department::query()->create(['name' => '営業1部']);

        $this->deleteJson("/api/departments/{$department->id}")->assertNoContent();

        $this->assertDatabaseMissing('departments', ['id' => $department->id]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'department', 'auditable_id' => $department->id, 'action' => 3]);
    }

    // R1-004
    public function test_営業と閲覧のみは一覧を取得できるが作成と変更と削除はできない(): void
    {
        $department = Department::query()->create(['name' => '営業1部']);

        foreach ([UserRole::Sales, UserRole::Viewer] as $role) {
            $this->actingAs($this->createUser($role, "{$role->name}@example.com"));

            $this->getJson('/api/departments')
                ->assertOk()
                ->assertJsonPath('data.0.can', ['update' => false, 'delete' => false]);
            $this->postJson('/api/departments', ['name' => '新部署'])->assertForbidden();
            $this->putJson("/api/departments/{$department->id}", ['name' => '新部署', 'lock_version' => 0])->assertForbidden();
            $this->deleteJson("/api/departments/{$department->id}")->assertForbidden();
        }

        $this->assertDatabaseHas('departments', ['id' => $department->id, 'name' => '営業1部']);
    }

    public function test_古い版での名前変更は409になる(): void
    {
        $this->actingAs($this->createUser());
        $department = Department::query()->create(['name' => '営業1部']);

        $this->putJson("/api/departments/{$department->id}", ['name' => '先に保存', 'lock_version' => 0])->assertOk();
        $this->putJson("/api/departments/{$department->id}", ['name' => '後から保存', 'lock_version' => 0])
            ->assertStatus(409);

        $this->assertSame('先に保存', $department->fresh()->name);
    }

    public function test_一覧は所属人数とcanを返し名前順に並ぶ(): void
    {
        $this->actingAs($this->createUser());
        $second = Department::query()->create(['name' => 'B部']);
        $first = Department::query()->create(['name' => 'A部']);
        User::factory()->count(2)->create(['department_id' => $first->id]);

        $this->getJson('/api/departments')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'A部')
            ->assertJsonPath('data.0.users_count', 2)
            ->assertJsonPath('data.0.can', ['update' => true, 'delete' => false])
            ->assertJsonPath('data.1.id', $second->id)
            ->assertJsonPath('data.1.users_count', 0)
            ->assertJsonPath('data.1.can', ['update' => true, 'delete' => true])
            ->assertJsonPath('meta.total', 2);
    }

    public function test_存在しない部署は404になる(): void
    {
        $this->actingAs($this->createUser());

        $this->putJson('/api/departments/01JXXXXXXXXXXXXXXXXXXXXXXX', ['name' => 'x', 'lock_version' => 0])->assertNotFound();
        $this->deleteJson('/api/departments/01JXXXXXXXXXXXXXXXXXXXXXXX')->assertNotFound();
    }
}
