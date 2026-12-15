<?php

namespace App\UseCases\Product;

use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Models\Product;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateProductAction
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly AuditTrail $audit,
        private readonly ProductCodeGuard $codeGuard,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 版（409）（R1-006）。在庫数は変えない。
     *
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(string $id, int $expectedVersion, array $attributes): Product
    {
        try {
            return DB::transaction(function () use ($id, $expectedVersion, $attributes): Product {
                $product = $this->products->lockById($id);

                Gate::authorize('update', $product);

                if ($product->lock_version !== $expectedVersion) {
                    throw new ConflictException;
                }

                $before = $this->audit->snapshot($product);
                $updated = $this->products->updateWithLockVersion($product, $expectedVersion, $attributes);
                $this->audit->updated($updated, $before);

                return $updated;
            });
        } catch (QueryException $e) {
            $this->codeGuard->throwIfDuplicate($e);

            throw $e;
        }
    }
}
