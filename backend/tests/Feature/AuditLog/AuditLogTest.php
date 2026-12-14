<?php

namespace Tests\Feature\AuditLog;

use App\Enums\AuditAction;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Feature\Auth\AuthTestCase;

class AuditLogTest extends AuthTestCase
{
    // TC-182
    public function test_ユーザーのパスワードを変更しても操作履歴にパスワードが記録されない(): void
    {
        $admin = $this->createUser();
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');
        $this->actingAs($admin);

        $this->putJson("/api/users/{$sales->id}", [
            'name' => '変更後の名前',
            'email' => 'sales@example.com',
            'role' => UserRole::Sales->value,
            'department_id' => null,
            'is_active' => true,
            'password' => 'new-password',
            'lock_version' => 0,
        ])->assertOk();
        $this->postJson('/api/users', [
            'name' => '作成した人',
            'email' => 'created@example.com',
            'password' => 'secret-password',
            'role' => UserRole::Viewer->value,
        ])->assertCreated();

        $logs = $this->getJson('/api/audit-logs')->assertOk();
        $this->assertStringNotContainsString('argon', $logs->getContent());
        $this->assertStringNotContainsString('new-password', $logs->getContent());
        $this->assertStringNotContainsString('remember_token', $logs->getContent());
        $this->assertStringNotContainsString('lock_version', $logs->getContent());
        $this->assertStringNotContainsString('secret-password', $logs->getContent());

        $updated = AuditLog::query()->where('action', AuditAction::Updated)->sole();
        $this->assertSame($admin->id, $updated->user_id);
        $this->assertSame('user', $updated->auditable_type);
        $this->assertSame($sales->id, $updated->auditable_id);
        $this->assertSame(['name' => $sales->name, 'password' => '（非表示）'], $updated->before);
        $this->assertSame(['name' => '変更後の名前', 'password' => '（変更）'], $updated->after);
    }

    public function test_作成は変更後の値だけを記録し部署の変更前後も記録する(): void
    {
        $this->actingAs($this->createUser());

        $id = $this->postJson('/api/departments', ['name' => '営業1部'])->assertCreated()->json('data.id');
        $this->putJson("/api/departments/{$id}", ['name' => '第一営業部', 'lock_version' => 0])->assertOk();

        $created = AuditLog::query()->where('action', AuditAction::Created)->sole();
        $this->assertNull($created->before);
        $this->assertSame('営業1部', $created->after['name']);

        $updated = AuditLog::query()->where('action', AuditAction::Updated)->sole();
        $this->assertSame('department', $updated->auditable_type);
        $this->assertSame(['name' => '営業1部'], $updated->before);
        $this->assertSame(['name' => '第一営業部'], $updated->after);
    }

    public function test_ロールや有効の変更は変わった項目だけが数値と真偽値で記録される(): void
    {
        $admin = $this->createUser();
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');
        $this->actingAs($admin);

        $this->putJson("/api/users/{$sales->id}", [
            'name' => $sales->name,
            'email' => $sales->email,
            'role' => UserRole::Viewer->value,
            'department_id' => null,
            'is_active' => false,
            'lock_version' => 0,
        ])->assertOk();

        $log = AuditLog::query()->sole();
        $this->assertSame(['role' => 2, 'is_active' => true], $log->before);
        $this->assertSame(['role' => 3, 'is_active' => false], $log->after);
    }

    public function test_パスワードだけの変更は値を伏せた印つきで1件残る(): void
    {
        $admin = $this->createUser();
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');
        $this->actingAs($admin);

        $this->putJson("/api/users/{$sales->id}", [
            'name' => $sales->name,
            'email' => $sales->email,
            'role' => $sales->role->value,
            'department_id' => null,
            'is_active' => true,
            'password' => 'new-password',
            'lock_version' => 0,
        ])->assertOk();

        $log = AuditLog::query()->sole();
        $this->assertSame(['password' => '（非表示）'], $log->before);
        $this->assertSame(['password' => '（変更）'], $log->after);
        $this->assertStringNotContainsString('argon', (string) json_encode($log->getAttributes()));
        $this->assertStringNotContainsString('new-password', (string) json_encode($log->getAttributes()));
    }

    public function test_記録しない項目だけが変わる更新では履歴を残さない(): void
    {
        $admin = $this->createUser();
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');
        $this->actingAs($admin);

        $this->putJson("/api/users/{$sales->id}", [
            'name' => $sales->name,
            'email' => $sales->email,
            'role' => $sales->role->value,
            'department_id' => null,
            'is_active' => true,
            'lock_version' => 0,
        ])->assertOk();

        $this->assertSame(0, AuditLog::query()->count());
    }

    // TC-183
    public function test_営業は操作履歴を取得できない(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));

        $this->getJson('/api/audit-logs')->assertForbidden();
    }

    public function test_未ログインは操作履歴を取得できない(): void
    {
        $this->getJson('/api/audit-logs')->assertUnauthorized();
    }

    public function test_操作履歴は新しい順で絞り込みとページ送りができる(): void
    {
        $admin = $this->createUser();
        $other = $this->createUser(UserRole::Sales, 'sales@example.com');
        $this->actingAs($admin);

        Carbon::setTestNow('2026-12-01 10:00:00');
        $this->postJson('/api/departments', ['name' => '12月1日の部署'])->assertCreated();
        Carbon::setTestNow('2026-12-03 23:59:59');
        $this->postJson('/api/departments', ['name' => '12月3日の部署'])->assertCreated();
        Carbon::setTestNow('2026-12-05 00:00:00');
        $this->postJson('/api/users', [
            'name' => '作成した人',
            'email' => 'created@example.com',
            'password' => 'password123',
            'role' => UserRole::Sales->value,
        ])->assertCreated();
        Carbon::setTestNow();

        $this->getJson('/api/audit-logs')
            ->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.auditable_type', 'user')
            ->assertJsonPath('data.0.user.name', $admin->name)
            ->assertJsonPath('data.0.created_at', '2026-12-05T00:00:00+09:00')
            ->assertJsonPath('data.2.after.name', '12月1日の部署');
        $this->getJson('/api/audit-logs?auditable_type=department')->assertJsonPath('meta.total', 2);
        $this->getJson("/api/audit-logs?user_id={$other->id}")->assertJsonPath('meta.total', 0);
        // 終了日の当日分（23:59:59）を含む
        $this->getJson('/api/audit-logs?from=2026-12-02&to=2026-12-03')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.after.name', '12月3日の部署');
        $this->getJson('/api/audit-logs?from=2026-12-04')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/audit-logs?from=2026-12-05&to=2026-12-01')->assertStatus(422);
        $this->getJson('/api/audit-logs?from=abc')->assertStatus(422);
    }

    public function test_失敗した操作は履歴を残さない(): void
    {
        $this->actingAs($this->createUser());
        $department = Department::query()->create(['name' => '営業1部']);
        User::factory()->create(['department_id' => $department->id]);

        $this->putJson("/api/departments/{$department->id}", ['name' => '変更', 'lock_version' => 9])->assertStatus(409);
        $this->deleteJson("/api/departments/{$department->id}")->assertStatus(422);

        $this->assertSame(0, AuditLog::query()->count());
    }
}
