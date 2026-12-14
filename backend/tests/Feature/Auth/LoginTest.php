<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Hash;

class LoginTest extends AuthTestCase
{
    // TC-001
    public function test_正しい情報でログインでき自分の情報を取得できる(): void
    {
        $user = $this->createUser();

        $this->postLogin('test@example.com', 'password')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', 'test@example.com')
            ->assertJsonPath('data.role', UserRole::Admin->value)
            ->assertJsonMissingPath('data.password');

        $this->loginAs($user);
        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'test@example.com');
    }

    // TC-001b
    public function test_トークンがない更新系リクエストは419で拒否されデータは変わらない(): void
    {
        $user = $this->createUser();
        $this->loginAs($user);
        // テスト中は CSRF の検証が省かれるため、検証を行うミドルウェアに差し替える
        config(['sanctum.middleware.validate_csrf_token' => CsrfEnforcingMiddleware::class]);

        $payload = [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ];

        $this->putJson('/api/me/password', $payload)->assertStatus(419);
        $this->forgetResolvedGuards();
        $this->withHeader('X-XSRF-TOKEN', 'invalid')->putJson('/api/me/password', $payload)->assertStatus(419);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    // TC-002
    public function test_誤ったパスワードでは422になる(): void
    {
        $this->createUser();

        $this->postLogin('test@example.com', 'wrong-password')
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'メールアドレスまたはパスワードが正しくありません');
    }

    // TC-003
    public function test_存在しないメールでも同じメッセージの422になる(): void
    {
        $this->postLogin('nobody@example.com', 'password')
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'メールアドレスまたはパスワードが正しくありません');
    }

    // TC-005
    public function test_無効化されたユーザーはログインできない(): void
    {
        $this->createUser(isActive: false);

        $this->postLogin('test@example.com', 'password')
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'メールアドレスまたはパスワードが正しくありません');
    }

    // TC-006
    public function test_未ログインでは認証が必要な機能が401になる(): void
    {
        $this->getJson('/api/me')
            ->assertStatus(401)
            ->assertExactJson(['message' => 'ログインしてください']);
        $this->getJson('/api/me/badges')->assertStatus(401);
    }

    // TC-008
    public function test_ログアウトすると204になり以後の通信は401になる(): void
    {
        $user = $this->createUser();
        $this->loginAs($user);
        $this->getJson('/api/me')->assertOk();

        $this->forgetResolvedGuards();
        $response = $this->postJson('/api/logout');
        $response->assertNoContent();

        $cookie = $response->getCookie(config('session.cookie'), false);
        $this->assertNotNull($cookie);
        $this->withUnencryptedCookie(config('session.cookie'), $cookie->getValue());
        $this->forgetResolvedGuards();
        $this->getJson('/api/me')->assertStatus(401);
    }

    public function test_バッジ件数は固定で0を返す(): void
    {
        $this->loginAs($this->createUser());

        $this->getJson('/api/me/badges')
            ->assertOk()
            ->assertExactJson(['data' => ['unread_chat' => 0, 'unread_notifications' => 0, 'tasks_due' => 0]]);
    }

    // TC-017
    public function test_無効化されたユーザーは次のリクエストから401になる(): void
    {
        $user = $this->createUser(UserRole::Sales, 'sales1@example.com');
        $this->loginAs($user);
        $this->getJson('/api/me')->assertOk();

        $user->update(['is_active' => false]);
        $this->forgetResolvedGuards();

        $this->getJson('/api/me')
            ->assertStatus(401)
            ->assertJsonPath('message', 'ログインしてください');
    }

    public function test_無効化の判定はミドルウェア経由のルートすべてに掛かる(): void
    {
        $routes = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('auth:sanctum', $route->gatherMiddleware(), true));

        $this->assertNotEmpty($routes);
        foreach ($routes as $route) {
            $this->assertContains('active', $route->gatherMiddleware(), $route->uri().' に active がない');
        }
        $this->assertSame(EnsureUserIsActive::class, app('router')->getMiddleware()['active']);
    }
}

class CsrfEnforcingMiddleware extends ValidateCsrfToken
{
    protected function runningUnitTests()
    {
        return false;
    }
}
