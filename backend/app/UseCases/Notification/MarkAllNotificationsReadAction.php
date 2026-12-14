<?php

namespace App\UseCases\Notification;

use App\Interfaces\Repositories\AppNotificationRepositoryInterface;

class MarkAllNotificationsReadAction
{
    public function __construct(
        private readonly AppNotificationRepositoryInterface $notifications,
    ) {}

    public function __invoke(string $userId): void
    {
        $this->notifications->markAllRead($userId, now()->toImmutable());
    }
}
