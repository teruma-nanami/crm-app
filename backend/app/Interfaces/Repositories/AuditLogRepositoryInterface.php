<?php

namespace App\Interfaces\Repositories;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use Illuminate\Pagination\LengthAwarePaginator;

interface AuditLogRepositoryInterface
{
    /**
     * 操作履歴を1件保存する（差分の判断は AuditTrail が行う）。
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function create(
        AuditAction $action,
        string $auditableType,
        string $auditableId,
        ?array $before,
        ?array $after,
        ?string $userId,
    ): AuditLog;

    /**
     * 新しい順の一覧。
     *
     * @param  array{auditable_type?: string, user_id?: string, from?: string, to?: string}  $filters  from・to は `YYYY-MM-DD`（日本時間の日付）
     * @return LengthAwarePaginator<int, AuditLog>
     */
    public function paginate(array $filters): LengthAwarePaginator;
}
