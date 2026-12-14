<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;

/**
 * 商品・在庫の権限。ロールだけを判定する（ADR 3）。状態の条件は Action が 422 で、Resource の `can` が true/false で扱う。
 */
class ProductPolicy
{
    /** 閲覧は全ロール */
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Product $product): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $this->isAdmin($actor);
    }

    public function update(User $actor, Product $product): bool
    {
        return $this->isAdmin($actor);
    }

    public function archive(User $actor, Product $product): bool
    {
        return $this->isAdmin($actor);
    }

    public function unarchive(User $actor, Product $product): bool
    {
        return $this->isAdmin($actor);
    }

    public function delete(User $actor, Product $product): bool
    {
        return $this->isAdmin($actor);
    }

    /** 入庫は管理者と営業 */
    public function stockIn(User $actor, Product $product): bool
    {
        return in_array($actor->role, [UserRole::Admin, UserRole::Sales], true);
    }

    /** 棚卸しは管理者と営業 */
    public function stocktake(User $actor, Product $product): bool
    {
        return in_array($actor->role, [UserRole::Admin, UserRole::Sales], true);
    }

    private function isAdmin(User $actor): bool
    {
        return $actor->role === UserRole::Admin;
    }
}
