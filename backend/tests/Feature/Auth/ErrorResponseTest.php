<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Route;

class ErrorResponseTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')->prefix('api')->group(function () {
            Route::get('/_test/forbidden', fn () => abort(403));
            Route::get('/_test/conflict', fn () => abort(409, 'ほかのユーザーが先に更新しました。画面を再読み込みしてから、もう一度操作してください'));
        });
    }

    public function test_403は固定の文言のレスポンスで返る(): void
    {
        $this->getJson('/api/_test/forbidden')
            ->assertStatus(403)
            ->assertExactJson(['message' => 'この操作を行う権限がありません']);
    }

    public function test_404は文言のレスポンスで返る(): void
    {
        $this->getJson('/api/_test/not-found')
            ->assertStatus(404)
            ->assertExactJson(['message' => '対象が見つかりません']);
    }

    public function test_409は文言のレスポンスで返る(): void
    {
        $this->getJson('/api/_test/conflict')
            ->assertStatus(409)
            ->assertJsonPath('message', 'ほかのユーザーが先に更新しました。画面を再読み込みしてから、もう一度操作してください');
    }

    public function test_422はmessageとerrorsのレスポンスで返る(): void
    {
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJsonStructure(['message', 'errors' => ['email', 'password']]);
    }
}
