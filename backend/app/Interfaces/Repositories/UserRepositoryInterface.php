<?php

namespace App\Interfaces\Repositories;

use App\Models\User;

interface UserRepositoryInterface
{
    /**
     * 行ロック（`lockForUpdate`）をかけて最新の行を取り直す。トランザクション内で使う。
     */
    public function lockById(string $id): User;

    /**
     * パスワードを更新する（ハッシュ化は Model のキャストで行う）。
     */
    public function updatePassword(User $user, string $password): User;
}
