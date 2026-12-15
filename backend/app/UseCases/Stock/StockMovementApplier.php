<?php

namespace App\UseCases\Stock;

use App\Enums\NotificationType;
use App\Enums\StockMovementType;
use App\Interfaces\Repositories\AppNotificationRepositoryInterface;
use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Interfaces\Repositories\StockMovementRepositoryInterface;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Carbon\CarbonImmutable;

/**
 * 在庫を変える唯一の入口（ADR 4）。Action ではなく共有クラスで、トランザクションは呼び出し元の Action が持つ。
 * 在庫数の更新と `stock_movements` の追加を一緒に行う。商品行のロックは呼び出し元が済ませておく。
 */
class StockMovementApplier
{
    /** 在庫数の上限 */
    public const MAX_QUANTITY = 999_999;

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly StockMovementRepositoryInterface $movements,
        private readonly AppNotificationRepositoryInterface $notifications,
        private readonly UserRepositoryInterface $users,
    ) {}

    /**
     * 在庫を `$change` だけ増減し、履歴を追加する。増減後が 0〜999,999 を外れれば 422 で何も変えない。
     * 在庫が発注点以上から未満になったときは、在庫不足の通知を作る。`products.lock_version` は変えない。
     *
     * @param  Product  $lockedProduct  `lockForUpdate` で取り直した商品
     */
    public function apply(
        Product $lockedProduct,
        int $change,
        StockMovementType $type,
        ?string $orderId,
        ?string $note,
        User $user,
        CarbonImmutable $now,
    ): StockMovement {
        $before = $lockedProduct->stock_quantity;
        $after = $before + $change;

        if ($after > self::MAX_QUANTITY) {
            throw new BusinessRuleException(
                '在庫数は '.number_format(self::MAX_QUANTITY).' を超えられません',
                ['quantity' => ['在庫数は '.number_format(self::MAX_QUANTITY).' を超えられません']],
            );
        }
        if ($after < 0) {
            throw new BusinessRuleException(
                '在庫数は0未満にできません',
                ['quantity' => ['在庫数は0未満にできません']],
            );
        }

        $product = $this->products->updateStockQuantity($lockedProduct, $after);
        $movement = $this->movements->create([
            'product_id' => $product->id,
            'type' => $type,
            'quantity_change' => $change,
            'quantity_after' => $after,
            'order_id' => $orderId,
            'user_id' => $user->id,
            'note' => $note,
            'created_at' => $now,
        ]);

        if ($before >= $product->reorder_point && $after < $product->reorder_point) {
            $this->notifications->notify(
                $this->users->activeAdminAndSalesIds(),
                NotificationType::LowStock,
                'product',
                $product->id,
                self::lowStockMessage($product),
                $now,
            );
        }

        return $movement;
    }

    /**
     * 在庫不足の通知の文（毎日の定時処理でも同じ文を使う）。
     */
    public static function lowStockMessage(Product $product): string
    {
        return "在庫不足：{$product->name}（在庫 {$product->stock_quantity}／発注点 {$product->reorder_point}）";
    }
}
