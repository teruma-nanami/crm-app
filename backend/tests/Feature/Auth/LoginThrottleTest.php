<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class LoginThrottleTest extends AuthTestCase
{
    private const TOO_MANY = 'ログインの試行回数が多すぎます。1分後にもう一度お試しください';

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function failTimes(int $times): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->postLogin('test@example.com', 'wrong-password')->assertStatus(422);
        }
    }

    // TC-004
    public function test_5回目の失敗は422で6回目は正しいパスワードでも429になる(): void
    {
        Carbon::setTestNow('2026-12-14 10:00:00');
        $this->createUser();

        $this->failTimes(5);

        $this->postLogin('test@example.com', 'password')
            ->assertStatus(429)
            ->assertJsonPath('message', self::TOO_MANY);
    }

    // TC-004a
    public function test_ロックは5回目の失敗から59秒後は429で60秒後は成功する(): void
    {
        Carbon::setTestNow('2026-12-14 10:00:00');
        $this->createUser();
        $this->failTimes(5);

        Carbon::setTestNow('2026-12-14 10:00:59');
        $this->postLogin('test@example.com', 'password')->assertStatus(429);

        Carbon::setTestNow('2026-12-14 10:01:00');
        $this->postLogin('test@example.com', 'password')->assertOk();
    }

    // TC-004b
    public function test_ログイン成功で失敗回数が消える(): void
    {
        $this->createUser();

        $this->failTimes(4);
        $this->postLogin('test@example.com', 'password')->assertOk();
        $this->failTimes(1);
        $this->postLogin('test@example.com', 'password')->assertOk();
    }

    // R1-002：失敗を1分以上空けて5回行ってもロックされる
    public function test_失敗を1分以上空けて5回行うとロックされる(): void
    {
        Carbon::setTestNow('2026-12-14 10:00:00');
        $this->createUser();

        for ($i = 0; $i < 5; $i++) {
            if ($i > 0) {
                Carbon::setTestNow(now()->addSeconds(90));
            }
            $this->postLogin('test@example.com', 'wrong-password')->assertStatus(422);
        }

        $this->postLogin('test@example.com', 'password')->assertStatus(429);
    }

    // R1-002：ロックが解けた後に失敗すると回数が6になり、再び60秒ロックする
    public function test_ロック明けの失敗で再びロックされる(): void
    {
        Carbon::setTestNow('2026-12-14 10:00:00');
        $this->createUser();
        $this->failTimes(5);

        Carbon::setTestNow('2026-12-14 10:01:00');
        $this->postLogin('test@example.com', 'wrong-password')->assertStatus(422);
        $this->postLogin('test@example.com', 'password')->assertStatus(429);

        Carbon::setTestNow('2026-12-14 10:02:00');
        $this->postLogin('test@example.com', 'password')->assertOk();
    }

    public function test_メールアドレスの大文字小文字は同じ回数として数える(): void
    {
        $this->createUser();

        foreach (['test@example.com', 'TEST@example.com', 'Test@Example.com', 'test@EXAMPLE.com', 'TEST@EXAMPLE.COM'] as $email) {
            $this->postLogin($email, 'wrong-password')->assertStatus(422);
        }

        $this->postLogin('test@example.com', 'password')->assertStatus(429);
    }

    public function test_別のメールアドレスにはロックが及ばない(): void
    {
        $this->createUser();
        $this->createUser(email: 'other@example.com');
        $this->failTimes(5);

        $this->postLogin('other@example.com', 'password')->assertOk();
    }

    // R1-002：キーごとの排他。同じキーの処理中は後続が待ち、時間内に取れなければ429にする
    public function test_同じキーの処理中に別の試行は排他ロックで待たされる(): void
    {
        $this->createUser();
        $key = 'login:'.sha1('test@example.com|127.0.0.1');
        $held = Cache::lock($key, 10);
        $this->assertTrue($held->get());

        $this->postLogin('test@example.com', 'password')->assertStatus(429);

        $held->release();
        $this->postLogin('test@example.com', 'password')->assertOk();
    }
}
