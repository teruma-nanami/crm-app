<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

/**
 * 受注の権限。ロールと担当だけを判定する（R1-013）。キャンセル・請求の作成は受注の担当営業（`orders.owner_id`）と管理者が行う。
 * 請求済み・キャンセル済みなどの状態の条件は、Action が 422 で、Resource の `can` が true/false で扱う（R1-006）。
 */
class OrderPolicy
{
    /** 閲覧は全ロール */
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Order $order): bool
    {
        return true;
    }

    public function cancel(User $actor, Order $order): bool
    {
        return $this->isManager($actor, $order);
    }

    public function createInvoice(User $actor, Order $order): bool
    {
        return $this->isManager($actor, $order);
    }

    /** 管理者、または担当営業が自分の営業 */
    private function isManager(User $actor, Order $order): bool
    {
        return $actor->role === UserRole::Admin
            || ($actor->role === UserRole::Sales && $order->owner_id === $actor->id);
    }
}
