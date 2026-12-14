<?php

namespace App\UseCases\Product;

use App\Enums\StockMovementType;
use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Models\Product;
use App\Models\User;
use App\UseCases\Shared\ConcurrencyProbe;
use App\UseCases\Stock\StockMovementApplier;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StockInAction
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly StockMovementApplier $applier,
    ) {}

    /**
     * 商品行をロックして入庫する。判定の順は、ロック → 権限（403）→ 在庫の範囲（422）。
     * 商品の版は使わない（在庫の操作と商品情報の編集を互いに邪魔させない。ADR 5）。
     */
    public function __invoke(string $id, int $quantity, ?string $note): Product
    {
        return DB::transaction(function () use ($id, $quantity, $note): Product {
            ConcurrencyProbe::reach('stock.before-product-lock');
            $product = $this->products->lockById($id);

            Gate::authorize('stockIn', $product);

            $this->applier->apply($product, $quantity, StockMovementType::StockIn, null, $note, $this->actor(), now()->toImmutable());

            return $product;
        });
    }

    private function actor(): User
    {
        $user = Auth::user();
        assert($user instanceof User);

        return $user;
    }
}
