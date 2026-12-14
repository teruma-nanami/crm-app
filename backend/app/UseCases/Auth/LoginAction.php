<?php

namespace App\UseCases\Auth;

use App\Models\User;
use App\UseCases\Auth\Exceptions\TooManyLoginAttemptsException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * ログイン。試行制限は ADR 2、キーごとの直列化は R1-002 のとおり。
 */
class LoginAction
{
    /** ロックするまでの失敗回数 */
    private const MAX_FAILED_ATTEMPTS = 5;

    /** 失敗回数を保持する秒数（最後の失敗から） */
    private const ATTEMPT_TTL_SECONDS = 600;

    /** ロック中の秒数 */
    private const LOCKOUT_SECONDS = 60;

    /** キー単位の排他ロックの有効秒数・待ち秒数 */
    private const MUTEX_SECONDS = 5;

    private const MUTEX_WAIT_SECONDS = 3;

    public function __invoke(string $email, string $password, string $ip): User
    {
        $hash = sha1(Str::lower($email).'|'.$ip);
        $mutex = Cache::lock("login:{$hash}", self::MUTEX_SECONDS);

        try {
            $mutex->block(self::MUTEX_WAIT_SECONDS);
        } catch (LockTimeoutException) {
            throw new TooManyLoginAttemptsException;
        }

        try {
            return $this->attempt($email, $password, $hash);
        } finally {
            $mutex->release();
        }
    }

    private function attempt(string $email, string $password, string $hash): User
    {
        $countKey = "login:count:{$hash}";
        $lockoutKey = "login:lockout:{$hash}";

        $lockoutUntil = Cache::get($lockoutKey);
        if ($lockoutUntil !== null && now()->getTimestamp() < $lockoutUntil) {
            throw new TooManyLoginAttemptsException;
        }

        $succeeded = Auth::guard('web')->attempt([
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);

        if (! $succeeded) {
            $this->recordFailure($countKey, $lockoutKey);

            throw ValidationException::withMessages([
                'email' => ['メールアドレスまたはパスワードが正しくありません'],
            ]);
        }

        Cache::forget($countKey);
        Cache::forget($lockoutKey);
        session()->regenerate();

        /** @var User */
        return Auth::guard('web')->user();
    }

    private function recordFailure(string $countKey, string $lockoutKey): void
    {
        $count = (int) Cache::get($countKey, 0) + 1;
        Cache::put($countKey, $count, self::ATTEMPT_TTL_SECONDS);

        if ($count >= self::MAX_FAILED_ATTEMPTS) {
            Cache::put(
                $lockoutKey,
                now()->addSeconds(self::LOCKOUT_SECONDS)->getTimestamp(),
                self::ATTEMPT_TTL_SECONDS,
            );
        }
    }
}
