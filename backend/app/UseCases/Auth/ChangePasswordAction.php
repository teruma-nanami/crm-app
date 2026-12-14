<?php

namespace App\UseCases\Auth;

use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ChangePasswordAction
{
    public function __construct(private readonly UserRepositoryInterface $users) {}

    /**
     * 行をロックして取り直した最新のパスワードで現在のパスワードを照合してから保存する。
     * 同時に2回変更されても、後続は新しいハッシュと照合されるため 422 になる。
     */
    public function __invoke(User $user, string $currentPassword, string $password): User
    {
        return DB::transaction(function () use ($user, $currentPassword, $password): User {
            $latest = $this->users->lockById($user->id);

            if (! Hash::check($currentPassword, $latest->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['現在のパスワードが正しくありません'],
                ]);
            }

            return $this->users->updatePassword($latest, $password);
        });
    }
}
