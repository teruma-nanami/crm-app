<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\User;

class ActivityPolicy
{
    /** 閲覧は全ロール */
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Admin, UserRole::Sales], true);
    }

    public function update(User $actor, Activity $activity): bool
    {
        return $this->isRecorder($actor, $activity);
    }

    public function delete(User $actor, Activity $activity): bool
    {
        return $this->isRecorder($actor, $activity);
    }

    /** 管理者、または記録した本人の営業 */
    private function isRecorder(User $actor, Activity $activity): bool
    {
        return $actor->role === UserRole::Admin
            || ($actor->role === UserRole::Sales && $activity->user_id === $actor->id);
    }
}
