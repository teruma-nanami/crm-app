<?php

namespace App\UseCases\Notification;

use App\Interfaces\Repositories\AppNotificationRepositoryInterface;
use Carbon\CarbonImmutable;

class PruneNotificationsAction
{
    /** 通知を残す日数（これより古い通知を消す） */
    private const RETENTION_DAYS = 90;

    public function __construct(
        private readonly AppNotificationRepositoryInterface $notifications,
    ) {}

    /**
     * 作成から90日を過ぎた通知を削除し、削除した件数を返す。
     * 日数は日付で数える（90日前の日に作った通知は、時刻に関わらず残す）。
     */
    public function __invoke(CarbonImmutable $now): int
    {
        return $this->notifications->deleteCreatedBefore($now->subDays(self::RETENTION_DAYS)->startOfDay());
    }
}
