<?php

namespace App\UseCases\Product;

use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Models\Product;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UnarchiveProductAction
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 状態（422）。`lock_version` を1進める。
     */
    public function __invoke(string $id): Product
    {
        return DB::transaction(function () use ($id): Product {
            $product = $this->products->lockById($id);

            Gate::authorize('unarchive', $product);

            if (! $product->isArchived()) {
                throw new BusinessRuleException('アーカイブされていません');
            }

            $before = $this->audit->snapshot($product);
            $updated = $this->products->updateWithLockVersion($product, $product->lock_version, ['archived_at' => null]);
            $this->audit->stateChanged($updated, $before);

            return $updated;
        });
    }
}
