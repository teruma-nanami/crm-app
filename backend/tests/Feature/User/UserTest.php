<?php

namespace Tests\Feature\User;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\User;
use Tests\Feature\Auth\AuthTestCase;

class UserTest extends AuthTestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function newUserPayload(array $overrides = []): array
    {
        return [
            'name' => '新しい営業',
            'email' => 'new-sales@example.com',
            'password' => 'password123',
            'role' => UserRole::Sales->value,
            'department_id' => null,
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function updatePayload(User $user, array $overrides = []): array
    {
        // 作ったばかりのモデルには DB の既定値（lock_version）が入っていないため、取り直す
        $user = $user->fresh();

        return [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'department_id' => $user->department_id,
            'is_active' => $user->is_active,
            'lock_version' => $user->lock_version,
            ...$overrides,
        ];
    }

    // TC-012
    public function test_管理者がユーザーを作成でき作成したユーザーでログインできる(): void
    {
        $department = Department::query()->create(['name' => '営業1部']);
        $this->actingAs($this->createUser());

        $this->postJson('/api/users', $this->newUserPayload(['department_id' => $department->id]))
            ->assertCreated()
            ->assertJsonPath('data.email', 'new-sales@example.com')
            ->assertJsonPath('data.role', UserRole::Sales->value)
            ->assertJsonPath('data.department.name', '営業1部')
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.lock_version', 0)
            ->assertJsonMissingPath('data.password');

        $this->forgetResolvedGuards();
        $this->postLogin('new-sales@example.com', 'password123')
            ->assertOk()
            ->assertJsonPath('data.department.name', '営業1部');
    }

    // TC-013
    public function test_既存と同じメールのユーザーは作成できない(): void
    {
        $this->actingAs($this->createUser());
        $this->createUser(UserRole::Sales, 'new-sales@example.com');

        $this->postJson('/api/users', $this->newUserPayload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    // TC-014
    public function test_営業はユーザーを作成できない(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));

        $this->postJson('/api/users', $this->newUserPayload())->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'new-sales@example.com']);
    }

    // R1-004
    public function test_営業と閲覧のみは一覧を取得できるが詳細と更新と作成はできない(): void
    {
        $target = $this->createUser(UserRole::Sales, 'target@example.com');

        foreach ([UserRole::Sales, UserRole::Viewer] as $role) {
            $this->actingAs($this->createUser($role, "{$role->name}@example.com"));

            $this->getJson('/api/users')->assertOk()->assertJsonFragment(['email' => 'target@example.com']);
            $this->getJson("/api/users/{$target->id}")->assertForbidden();
            $this->putJson("/api/users/{$target->id}", $this->updatePayload($target))->assertForbidden();
            $this->postJson('/api/users', $this->newUserPayload())->assertForbidden();
        }
    }

    public function test_未ログインは401になる(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
    }

    public function test_一覧は絞り込みと並び替えとページ送りができる(): void
    {
        $department = Department::query()->create(['name' => '営業1部']);
        $this->actingAs($this->createUser());
        User::factory()->create(['name' => '山田', 'email' => 'yamada@example.com', 'department_id' => $department->id]);
        User::factory()->create(['name' => '鈴木', 'email' => 'suzuki@example.com', 'is_active' => false]);
        User::factory()->count(20)->create();

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 23)
            ->assertJsonPath('meta.last_page', 2);
        $this->getJson("/api/users?department_id={$department->id}")
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.department.name', '営業1部');
        $this->getJson('/api/users?q=suzuki')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/users?is_active=0')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/users?role=1')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/users?q=%25')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/users?q=yamada&sort=-email')->assertJsonPath('data.0.name', '山田');
        // 許可していない並び順は既定の並びになる
        $this->getJson('/api/users?sort=password')->assertOk();
        $this->getJson('/api/users?role[]=1')->assertStatus(422);
    }

    // TC-015
    public function test_ほかに有効な管理者がいれば自分を無効化でき以後は401になる(): void
    {
        $admin = $this->createUser();
        $this->createUser(UserRole::Admin, 'admin2@example.com');
        $this->loginAs($admin);

        $this->putJson("/api/users/{$admin->id}", $this->updatePayload($admin, ['is_active' => false]))
            ->assertOk()
            ->assertJsonPath('data.is_active', false)
            ->assertJsonPath('data.lock_version', 1);

        $this->forgetResolvedGuards();
        $this->getJson('/api/me')->assertUnauthorized();
    }

    // TC-016
    public function test_ほかに有効な管理者がいればロールを営業に変えられる(): void
    {
        $admin = $this->createUser();
        $admin2 = $this->createUser(UserRole::Admin, 'admin2@example.com');
        $this->actingAs($admin);

        $this->putJson("/api/users/{$admin2->id}", $this->updatePayload($admin2, ['role' => UserRole::Sales->value]))
            ->assertOk()
            ->assertJsonPath('data.role', UserRole::Sales->value);
    }

    // TC-207
    public function test_最後の有効な管理者は自分を営業に変えられない(): void
    {
        $admin = $this->createUser();
        $this->createUser(UserRole::Admin, 'admin2@example.com', isActive: false);
        $this->actingAs($admin);

        $this->putJson("/api/users/{$admin->id}", $this->updatePayload($admin, ['role' => UserRole::Sales->value]))
            ->assertStatus(422)
            ->assertJsonPath('message', '管理者が1人もいなくなるため変更できません')
            ->assertJsonMissingPath('errors');

        $this->assertSame(UserRole::Admin, $admin->fresh()->role);
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_最後の有効な管理者は無効化もできない(): void
    {
        $admin = $this->createUser();
        $this->actingAs($admin);

        $this->putJson("/api/users/{$admin->id}", $this->updatePayload($admin, ['is_active' => false]))
            ->assertStatus(422);
    }

    public function test_管理者でないユーザーの変更は管理者が1人でも許される(): void
    {
        $admin = $this->createUser();
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');
        $this->actingAs($admin);

        $this->putJson("/api/users/{$sales->id}", $this->updatePayload($sales, ['is_active' => false]))
            ->assertOk();
    }

    // TC-017
    public function test_無効化されたユーザーは次の_ap_i呼び出しで401になる(): void
    {
        $admin = $this->createUser();
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');

        $response = $this->postLogin('sales@example.com', 'password')->assertOk();
        $salesSession = $response->getCookie(config('session.cookie'), false)->getValue();
        $this->forgetResolvedGuards();
        $this->withUnencryptedCookie(config('session.cookie'), $salesSession)->getJson('/api/me')->assertOk();

        $this->forgetResolvedGuards();
        $this->actingAs($admin)
            ->putJson("/api/users/{$sales->id}", $this->updatePayload($sales, ['is_active' => false]))
            ->assertOk();

        $this->forgetResolvedGuards();
        $this->withUnencryptedCookie(config('session.cookie'), $salesSession)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_古い版での更新は409になり内容は変わらない(): void
    {
        $admin = $this->createUser();
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');
        $this->actingAs($admin);

        $stale = $this->updatePayload($sales, ['name' => '後から保存']);

        $this->putJson("/api/users/{$sales->id}", $this->updatePayload($sales, ['name' => '先に保存']))->assertOk();
        $this->putJson("/api/users/{$sales->id}", $stale)
            ->assertStatus(409)
            ->assertJsonPath('message', 'ほかのユーザーが先に更新しました。画面を再読み込みしてから、もう一度操作してください');

        $this->assertSame('先に保存', $sales->fresh()->name);
    }

    // R1-006：古い版と状態不適合が重なるときは、版（409）を先に返す
    public function test_版の不一致は管理者が残らない判定より先に返る(): void
    {
        $admin = $this->createUser();
        $this->actingAs($admin);

        $this->putJson("/api/users/{$admin->id}", $this->updatePayload($admin, ['role' => UserRole::Sales->value, 'lock_version' => 5]))
            ->assertStatus(409);
    }

    public function test_パスワードを指定した更新ではパスワードが変わり指定しなければ変わらない(): void
    {
        $admin = $this->createUser();
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');
        $this->actingAs($admin);

        $this->putJson("/api/users/{$sales->id}", $this->updatePayload($sales, ['name' => '名前だけ']))->assertOk();
        $this->assertTrue(password_verify('password', $sales->fresh()->password));

        $this->putJson("/api/users/{$sales->id}", $this->updatePayload($sales->fresh(), ['password' => 'new-password']))
            ->assertOk()
            ->assertJsonMissingPath('data.password');
        $this->assertTrue(password_verify('new-password', $sales->fresh()->password));
    }

    public function test_更新の入力値を検証する(): void
    {
        $admin = $this->createUser();
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');
        $this->actingAs($admin);

        $this->putJson("/api/users/{$sales->id}", $this->updatePayload($sales, ['email' => 'test@example.com']))
            ->assertJsonValidationErrors('email');
        $this->putJson("/api/users/{$sales->id}", $this->updatePayload($sales, ['role' => 9]))
            ->assertJsonValidationErrors('role');
        $this->putJson("/api/users/{$sales->id}", $this->updatePayload($sales, ['department_id' => '01JXXXXXXXXXXXXXXXXXXXXXXX']))
            ->assertJsonValidationErrors('department_id');
        $this->putJson("/api/users/{$sales->id}", $this->updatePayload($sales, ['password' => 'short']))
            ->assertJsonValidationErrors('password');
        $this->putJson("/api/users/{$sales->id}", $this->updatePayload($sales, ['name' => str_repeat('あ', 51)]))
            ->assertJsonValidationErrors('name');
        // 自分のメールのままの更新は一意の検証に掛からない
        $this->putJson("/api/users/{$sales->id}", $this->updatePayload($sales))->assertOk();
    }

    public function test_詳細は管理者だけが取得できcanを返す(): void
    {
        $admin = $this->createUser();
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');
        $this->actingAs($admin);

        $this->getJson("/api/users/{$sales->id}")
            ->assertOk()
            ->assertJsonPath('data.can.update', true)
            ->assertJsonPath('data.lock_version', 0);
        $this->getJson('/api/users/01JXXXXXXXXXXXXXXXXXXXXXXX')->assertNotFound();
    }

    public function test_meに部署が含まれ部署なしはnullになる(): void
    {
        $department = Department::query()->create(['name' => '営業1部']);
        $sales = User::factory()->create(['role' => UserRole::Sales, 'department_id' => $department->id]);

        $this->actingAs($sales);
        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.department', ['id' => $department->id, 'name' => '営業1部']);

        $this->actingAs($this->createUser());
        $this->getJson('/api/me')->assertOk()->assertJsonPath('data.department', null);
    }
}
