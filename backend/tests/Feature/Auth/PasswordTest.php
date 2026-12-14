<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\UseCases\Auth\ChangePasswordAction;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PasswordTest extends AuthTestCase
{
    /**
     * @return array<string, string>
     */
    private function payload(string $new = 'new-pass', string $current = 'password'): array
    {
        return [
            'current_password' => $current,
            'password' => $new,
            'password_confirmation' => $new,
        ];
    }

    // TC-009
    public function test_8文字のパスワードに変更でき新しいパスワードでログインできる(): void
    {
        $user = $this->createUser();
        $this->loginAs($user);

        $this->putJson('/api/me/password', $this->payload('abcd1234'))
            ->assertOk()
            ->assertJsonPath('data.email', 'test@example.com');

        $this->postLogin('test@example.com', 'abcd1234')->assertOk();
    }

    // TC-010
    public function test_7文字のパスワードは422になる(): void
    {
        $user = $this->createUser();
        $this->loginAs($user);

        $this->putJson('/api/me/password', $this->payload('abcd123'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    // TC-011
    public function test_現在のパスワードが誤っていると422になる(): void
    {
        $user = $this->createUser();
        $this->loginAs($user);

        $this->putJson('/api/me/password', $this->payload(current: 'wrong-password'))
            ->assertStatus(422)
            ->assertJsonValidationErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_確認用のパスワードが違うと422になる(): void
    {
        $this->loginAs($this->createUser());

        $this->putJson('/api/me/password', [
            'current_password' => 'password',
            'password' => 'abcd1234',
            'password_confirmation' => 'abcd12345',
        ])->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_73文字のパスワードは422になる(): void
    {
        $this->loginAs($this->createUser());

        $this->putJson('/api/me/password', $this->payload(str_repeat('a', 73)))
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_未ログインではパスワードを変更できない(): void
    {
        $this->putJson('/api/me/password', $this->payload())->assertStatus(401);
    }

    // R1-003：72バイトを超える全角72文字を設定でき、末尾だけ違うパスワードではログインできない
    public function test_72バイトを超える全角72文字のパスワードは末尾まで照合される(): void
    {
        $user = $this->createUser();
        $this->loginAs($user);
        $long = str_repeat('あ', 72);
        $this->assertGreaterThan(72, strlen($long));

        $this->putJson('/api/me/password', $this->payload($long))->assertOk();

        $this->postLogin('test@example.com', mb_substr($long, 0, 71).'い')->assertStatus(422);
        $this->postLogin('test@example.com', $long)->assertOk();
    }

    // R1-002：Request の検証後に DB のパスワードが変わっていたら、Action の再照合で 422 になる
    public function test_検証後にパスワードが変わっていたら_actionで422になる(): void
    {
        $user = $this->createUser();
        $stale = User::find($user->id);
        $user->forceFill(['password' => 'changed-elsewhere'])->save();

        try {
            app(ChangePasswordAction::class)($stale, 'password', 'abcd1234');
            $this->fail('ValidationException が投げられなかった');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('current_password', $e->errors());
        }

        $this->assertTrue(Hash::check('changed-elsewhere', $user->fresh()->password));
    }
}
