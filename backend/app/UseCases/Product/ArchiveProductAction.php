<?php

namespace App\UseCases\Product;

use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Models\Product;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ArchiveProductAction
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 状態（422）。版つきの操作ではないため、
     * 取り直した最新の版で更新し、`lock_version` を1進める。
     */
    public function __invoke(string $id): Product
    {
        return DB::transaction(function () use ($id): Product {
            $product = $this->products->lockById($id);

            Gate::authorize('archive', $product);

            if ($product->isArchived()) {
                throw new BusinessRuleException('すでにアーカイブされています');
            }

            $before = $this->audit->snapshot($product);
            $updated = $this->products->updateWithLockVersion($product, $product->lock_version, ['archived_at' => now()]);
            $this->audit->stateChanged($updated, $before);

            return $updated;
        });
    }
}
