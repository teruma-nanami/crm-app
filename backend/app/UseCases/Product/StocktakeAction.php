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

class StocktakeAction
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly StockMovementApplier $applier,
    ) {}

    /**
     * 商品行をロックし、ロック後の在庫との差で棚卸しする。差が0なら履歴を残さず何もしない。
     * 判定の順は、ロック → 権限（403）→ 在庫の範囲（422）。
     */
    public function __invoke(string $id, int $quantity, ?string $note): Product
    {
        return DB::transaction(function () use ($id, $quantity, $note): Product {
            ConcurrencyProbe::reach('stock.before-product-lock');
            $product = $this->products->lockById($id);

            Gate::authorize('stocktake', $product);

            $change = $quantity - $product->stock_quantity;
            if ($change !== 0) {
                $this->applier->apply($product, $change, StockMovementType::Stocktake, null, $note, $this->actor(), now()->toImmutable());
            }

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
