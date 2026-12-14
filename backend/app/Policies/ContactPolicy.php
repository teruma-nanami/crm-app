<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Contact;
use App\Models\User;

class ContactPolicy
{
    /** 閲覧は全ロール */
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Contact $contact): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Admin, UserRole::Sales], true);
    }

    public function update(User $actor, Contact $contact): bool
    {
        return $this->isManager($actor, $contact);
    }

    public function delete(User $actor, Contact $contact): bool
    {
        return $this->isManager($actor, $contact);
    }

    public function archive(User $actor, Contact $contact): bool
    {
        return $this->isManager($actor, $contact);
    }

    public function unarchive(User $actor, Contact $contact): bool
    {
        return $this->isManager($actor, $contact);
    }

    /** 管理者、または所属企業の担当営業が自分の営業 */
    private function isManager(User $actor, Contact $contact): bool
    {
        return $actor->role === UserRole::Admin
            || ($actor->role === UserRole::Sales && $contact->company->owner_id === $actor->id);
    }
}
