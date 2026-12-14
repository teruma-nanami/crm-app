<?php

namespace App\Interfaces\Repositories;

use App\Models\User;

interface UserRepositoryInterface
{
    /**
     * パスワードを更新する（ハッシュ化は Model のキャストで行う）。
     */
    public function updatePassword(User $user, string $password): User;
}
