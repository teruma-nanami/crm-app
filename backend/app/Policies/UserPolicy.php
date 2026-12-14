<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    /** 一覧は全ロール（担当者の選択肢に使う） */
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
