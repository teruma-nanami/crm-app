<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CompanySetting;
use App\Models\User;

class CompanySettingPolicy
{
    public function update(User $actor, CompanySetting $setting): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
