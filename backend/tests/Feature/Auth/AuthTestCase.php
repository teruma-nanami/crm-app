<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * 認証系テストの共通処理。フロントエンドからのリクエスト（Sanctum のステートフル）として送る。
 */
abstract class AuthTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeaders([
            'Origin' => 'http://localhost:3000',
            'Referer' => 'http://localhost:3000/',
            'Accept' => 'application/json',
        ]);
    }

    protected function createUser(UserRole $role = UserRole::Admin, string $email = 'test@example.com', bool $isActive = true): User
    {
        return User::factory()->create([
            'email' => $email,
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    /**
     * @return TestResponse<JsonResponse>
     */
    protected function postLogin(string $email, string $password): TestResponse
    {
        return $this->postJson('/api/login', ['email' => $email, 'password' => $password]);
    }

    /**
     * 実際にログインし、以後のリクエストにセッションの Cookie を引き継ぐ。
     */
    protected function loginAs(User $user, string $password = 'password'): void
    {
        $response = $this->postLogin($user->email, $password);
        $response->assertOk();

        $cookie = $response->getCookie(config('session.cookie'), false);
        $this->assertNotNull($cookie);
        $this->withUnencryptedCookie(config('session.cookie'), $cookie->getValue());
        $this->forgetResolvedGuards();
    }

    /**
     * 同じアプリケーションを使い回すテストでは、認証済みユーザーがガードに残るため破棄する。
     */
    protected function forgetResolvedGuards(): void
    {
        $this->app['auth']->forgetGuards();
    }
}
