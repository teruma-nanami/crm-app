<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Deal;
use App\Models\User;

/**
 * 商談の権限。ロールと担当だけを判定する。受注・失注などの状態の条件は、
 * Action が 422 で、Resource の `can` が true/false で扱う（R1-006）。
 */
class DealPolicy
{
    /** 閲覧は全ロール */
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Deal $deal): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return in_array($actor->role, [UserRole::Admin, UserRole::Sales], true);
    }

    public function update(User $actor, Deal $deal): bool
    {
        return $this->isManager($actor, $deal);
    }

    public function changeStage(User $actor, Deal $deal): bool
    {
        return $this->isManager($actor, $deal);
    }

    public function lose(User $actor, Deal $deal): bool
    {
        return $this->isManager($actor, $deal);
    }

    /** 失注の取り消しは管理者だけ */
    public function reopen(User $actor, Deal $deal): bool
    {
        return $actor->role === UserRole::Admin;
    }

    public function archive(User $actor, Deal $deal): bool
    {
        return $this->isManager($actor, $deal);
    }

    public function unarchive(User $actor, Deal $deal): bool
    {
        return $this->isManager($actor, $deal);
    }

    public function delete(User $actor, Deal $deal): bool
    {
        return $this->isManager($actor, $deal);
    }

    /** 見積の作成（見積の Issue が使う）。商談の担当営業と管理者 */
    public function createQuote(User $actor, Deal $deal): bool
    {
        return $this->isManager($actor, $deal);
    }

    /** 管理者、または担当営業が自分の営業 */
    private function isManager(User $actor, Deal $deal): bool
    {
        return $actor->role === UserRole::Admin
            || ($actor->role === UserRole::Sales && $deal->owner_id === $actor->id);
    }
}
