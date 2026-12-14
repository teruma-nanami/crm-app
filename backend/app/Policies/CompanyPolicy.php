<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    /** 閲覧は全ロール */
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Company $company): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Admin, UserRole::Sales], true);
    }

    public function update(User $actor, Company $company): bool
    {
        return $this->isManager($actor, $company);
    }

    public function delete(User $actor, Company $company): bool
    {
        return $this->isManager($actor, $company);
    }

    public function archive(User $actor, Company $company): bool
    {
        return $this->isManager($actor, $company);
    }

    public function unarchive(User $actor, Company $company): bool
    {
        return $this->isManager($actor, $company);
    }

    /** 担当営業の変更は、今の担当営業と管理者だけ */
    public function changeOwner(User $actor, Company $company): bool
    {
        return $this->isManager($actor, $company);
    }

    /** 管理者、または担当営業が自分の営業 */
    private function isManager(User $actor, Company $company): bool
    {
        return $actor->role === UserRole::Admin
            || ($actor->role === UserRole::Sales && $company->owner_id === $actor->id);
    }
}
