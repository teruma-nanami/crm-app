<?php

namespace App\Console\Commands;

use App\UseCases\Notification\PruneNotificationsAction;
use Illuminate\Console\Command;

class DailyNotificationsCommand extends Command
{
    protected $signature = 'app:daily-notifications';

    protected $description = '毎日の通知処理（古い通知の削除。種類ごとの通知の作成は後続の機能が足す）';

    public function handle(PruneNotificationsAction $prune): int
    {
        $deleted = $prune(now()->toImmutable());
        $this->info("90日を過ぎた通知を {$deleted} 件削除しました");

        return self::SUCCESS;
    }
}
