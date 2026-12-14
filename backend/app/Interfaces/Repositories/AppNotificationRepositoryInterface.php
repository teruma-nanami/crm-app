<?php

namespace App\Interfaces\Repositories;

use App\Enums\NotificationType;
use App\Models\AppNotification;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;

interface AppNotificationRepositoryInterface
{
    /**
     * 通知を作る。通知先・種類・対象・日付が同じ通知が既にあれば、その通知先の分は何もしない（既読の状態も変えない）。
     * 重複（一意キー違反）以外のエラーは例外のまま投げ、呼び出し元のトランザクションをロールバックさせる。
     *
     * @param  list<string>  $userIds
     */
    public function notify(
        array $userIds,
        NotificationType $type,
        string $subjectType,
        string $subjectId,
        string $message,
        CarbonImmutable $now,
    ): void;

    /**
     * 自分の通知の新しい順の一覧。
     *
     * @return LengthAwarePaginator<int, AppNotification>
     */
    public function paginateForUser(string $userId, bool $unreadOnly): LengthAwarePaginator;

    /**
     * 自分の通知を1件取る。ほかの人の通知・存在しない通知は ModelNotFoundException（404）。
     */
    public function findForUser(string $userId, int $id): AppNotification;

    /**
     * 既読にする。既に既読なら読んだ日時を変えない。
     */
    public function markRead(AppNotification $notification, CarbonImmutable $now): void;

    /**
     * 自分の未読をすべて既読にする。
     */
    public function markAllRead(string $userId, CarbonImmutable $now): void;

    public function countUnread(string $userId): int;

    /**
     * 基準日時より前に作られた通知を削除し、削除した件数を返す。
     */
    public function deleteCreatedBefore(CarbonImmutable $threshold): int;
}
