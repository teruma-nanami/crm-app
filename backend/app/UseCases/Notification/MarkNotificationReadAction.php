<?php

namespace App\UseCases\Notification;

use App\Interfaces\Repositories\AppNotificationRepositoryInterface;

class MarkNotificationReadAction
{
    public function __construct(
        private readonly AppNotificationRepositoryInterface $notifications,
    ) {}

    /**
     * 自分の通知を既読にする。ほかの人の通知は 404（存在を隠す）。
     */
    public function __invoke(string $userId, int $notificationId): void
    {
        $notification = $this->notifications->findForUser($userId, $notificationId);

        $this->notifications->markRead($notification, now()->toImmutable());
    }
}
