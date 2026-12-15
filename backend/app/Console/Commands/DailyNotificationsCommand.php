<?php

namespace App\Console\Commands;

use App\Enums\NotificationType;
use App\Interfaces\Repositories\AppNotificationRepositoryInterface;
use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\UseCases\Notification\PruneNotificationsAction;
use App\UseCases\Stock\StockMovementApplier;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class DailyNotificationsCommand extends Command
{
    protected $signature = 'app:daily-notifications';

    protected $description = '毎日の通知処理（在庫不足の通知の作成と、古い通知の削除。ほかの種類の通知は後続の機能が足す）';

    public function handle(
        PruneNotificationsAction $prune,
        ProductRepositoryInterface $products,
        UserRepositoryInterface $users,
        AppNotificationRepositoryInterface $notifications,
    ): int {
        $now = now()->toImmutable();

        $created = $this->notifyLowStock($products, $users, $notifications, $now);
        $this->info("在庫不足の商品 {$created} 件を通知の対象にしました");

        $deleted = $prune($now);
        $this->info("90日を過ぎた通知を {$deleted} 件削除しました");

        return self::SUCCESS;
    }

    /**
     * 発注点を下回る商品すべてについて、有効な管理者と営業全員へ在庫不足の通知を作る（同じ日の同じ通知は1回）。
     *
     * @return int 通知の対象にした商品の数
     */
    private function notifyLowStock(
        ProductRepositoryInterface $products,
        UserRepositoryInterface $users,
        AppNotificationRepositoryInterface $notifications,
        CarbonImmutable $now,
    ): int {
        $lowStock = $products->lowStock();
        $recipients = $users->activeAdminAndSalesIds();

        foreach ($lowStock as $product) {
            $notifications->notify(
                $recipients,
                NotificationType::LowStock,
                'product',
                $product->id,
                StockMovementApplier::lowStockMessage($product),
                $now,
            );
        }

        return $lowStock->count();
    }
}
