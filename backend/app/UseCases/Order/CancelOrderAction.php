<?php

namespace App\UseCases\Order;

use App\Enums\StockMovementType;
use App\Interfaces\Repositories\OrderRepositoryInterface;
use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\ConcurrencyProbe;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use App\UseCases\Stock\StockMovementApplier;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CancelOrderAction
{
    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly ProductRepositoryInterface $products,
        private readonly StockMovementApplier $applier,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 受注 → 商品（ID 昇順）の順にロックする（ADR 4）。判定の順は 権限（403）→ 状態（422）→ 在庫の上限（422）。版つきの操作ではない。
     * 戻した後の在庫が上限を超える商品が1つでもあれば、何も変えずに 422 にする。見積・商談の状態は変えない。
     */
    public function __invoke(string $id, ?CarbonInterface $now = null): Order
    {
        $now = ($now ?? now())->toImmutable();

        return DB::transaction(function () use ($id, $now): Order {
            $order = $this->orders->lockById($id);

            Gate::authorize('cancel', $order);

            if (! $order->isOrdered()) {
                throw new BusinessRuleException('この受注はキャンセルできません');
            }

            $returning = $this->returningQuantities($order);
            ConcurrencyProbe::reach('stock.before-product-lock');
            $products = $this->products->lockByIds(array_keys($returning));

            foreach ($returning as $productId => $quantity) {
                if ($products[$productId]->stock_quantity + $quantity > StockMovementApplier::MAX_QUANTITY) {
                    throw new BusinessRuleException('在庫の上限を超えるためキャンセルできません');
                }
            }

            foreach ($returning as $productId => $quantity) {
                $this->applier->apply($products[$productId], $quantity, StockMovementType::OrderCancel, $order->id, null, $this->actor(), $now);
            }

            $before = $this->audit->snapshot($order);
            $cancelled = $this->orders->markCancelled($order, $now);
            $this->audit->stateChanged($cancelled, $before);

            return $cancelled;
        });
    }

    /**
     * 商品ごとに戻す数量（同じ商品の行は合計する）。商品の ID の昇順。自由入力の行は在庫に関係しない。
     *
     * @return array<string, int>
     */
    private function returningQuantities(Order $order): array
    {
        $returning = [];
        foreach ($order->items as $item) {
            /** @var OrderItem $item */
            if ($item->product_id !== null) {
                $returning[$item->product_id] = ($returning[$item->product_id] ?? 0) + $item->quantity;
            }
        }
        ksort($returning);

        return $returning;
    }

    private function actor(): User
    {
        $user = Auth::user();
        assert($user instanceof User);

        return $user;
    }
}
