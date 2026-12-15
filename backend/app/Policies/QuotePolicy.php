<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Quote;
use App\Models\User;

/**
 * 見積の権限。ロールと担当だけを判定する（R1-013）。新規作成は商談の担当営業が行うため DealPolicy の `createQuote` が判定し、
 * 既存の見積の編集・提出・改版は見積の担当営業（`quotes.owner_id`）と管理者が行う。
 * 下書き・受注済みなどの状態の条件は、Action が 422 で、Resource の `can` が true/false で扱う（R1-006）。
 */
class QuotePolicy
{
    /** 閲覧は全ロール */
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Quote $quote): bool
    {
        return true;
    }

    public function update(User $actor, Quote $quote): bool
    {
        return $this->isManager($actor, $quote);
    }

    public function delete(User $actor, Quote $quote): bool
    {
        return $this->isManager($actor, $quote);
    }

    public function submit(User $actor, Quote $quote): bool
    {
        return $this->isManager($actor, $quote);
    }

    public function revise(User $actor, Quote $quote): bool
    {
        return $this->isManager($actor, $quote);
    }

    public function order(User $actor, Quote $quote): bool
    {
        return $this->isManager($actor, $quote);
    }

    /** PDF は閲覧できる全ロール */
    public function pdf(User $actor, Quote $quote): bool
    {
        return true;
    }

    /** 管理者、または担当営業が自分の営業 */
    private function isManager(User $actor, Quote $quote): bool
    {
        return $actor->role === UserRole::Admin
            || ($actor->role === UserRole::Sales && $quote->owner_id === $actor->id);
    }
}
