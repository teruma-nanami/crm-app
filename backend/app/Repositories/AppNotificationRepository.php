<?php

namespace App\Repositories;

use App\Enums\NotificationType;
use App\Interfaces\Repositories\AppNotificationRepositoryInterface;
use App\Models\AppNotification;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;

class AppNotificationRepository implements AppNotificationRepositoryInterface
{
    private const PER_PAGE = 20;

    /** 一意キー違反の SQLSTATE と MySQL のエラー番号 */
    private const SQLSTATE_INTEGRITY_CONSTRAINT = '23000';

    private const MYSQL_ERROR_DUPLICATE_ENTRY = 1062;

    public function notify(
        array $userIds,
        NotificationType $type,
        string $subjectType,
        string $subjectId,
        string $message,
        CarbonImmutable $now,
    ): void {
        // 1件が重複しても、ほかの通知先の分は作る。MySQL は失敗した文だけを取り消すため、呼び出し元のトランザクションは続けられる
        foreach (array_values(array_unique($userIds)) as $userId) {
            try {
                AppNotification::query()->create([
                    'user_id' => $userId,
                    'type' => $type,
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'message' => $message,
                    'notify_date' => $now->toDateString(),
                    'created_at' => $now,
                ]);
            } catch (QueryException $e) {
                if ($e->getCode() !== self::SQLSTATE_INTEGRITY_CONSTRAINT
                    || ($e->errorInfo[1] ?? null) !== self::MYSQL_ERROR_DUPLICATE_ENTRY) {
                    throw $e;
                }
            }
        }
    }

    public function paginateForUser(string $userId, bool $unreadOnly): LengthAwarePaginator
    {
        $query = AppNotification::query()->where('user_id', $userId);

        if ($unreadOnly) {
            $query->whereNull('read_at');
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }

    public function findForUser(string $userId, int $id): AppNotification
    {
        return AppNotification::query()
            ->where('user_id', $userId)
            ->findOrFail($id);
    }

    public function markRead(AppNotification $notification, CarbonImmutable $now): void
    {
        AppNotification::query()
            ->whereKey($notification->id)
            ->whereNull('read_at')
            ->update(['read_at' => $now]);
    }

    public function markAllRead(string $userId, CarbonImmutable $now): void
    {
        AppNotification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => $now]);
    }

    public function countUnread(string $userId): int
    {
        return AppNotification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
    }

    public function deleteCreatedBefore(CarbonImmutable $threshold): int
    {
        return AppNotification::query()
            ->where('created_at', '<', $threshold)
            ->delete();
    }
}
