<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    /** 一覧は全ロール（絞り込みや選択肢に使う） */
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function update(User $actor, Department $department): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function delete(User $actor, Department $department): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
