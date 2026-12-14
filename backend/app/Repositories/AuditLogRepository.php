<?php

namespace App\Repositories;

use App\Enums\AuditAction;
use App\Interfaces\Repositories\AuditLogRepositoryInterface;
use App\Models\AuditLog;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class AuditLogRepository implements AuditLogRepositoryInterface
{
    private const PER_PAGE = 20;

    public function create(
        AuditAction $action,
        string $auditableType,
        string $auditableId,
        ?array $before,
        ?array $after,
        ?string $userId,
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => $userId,
            'action' => $action,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'before' => $before,
            'after' => $after,
        ]);
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = AuditLog::query()->with('user:id,name');

        if (isset($filters['auditable_type'])) {
            $query->where('auditable_type', $filters['auditable_type']);
        }
        if (isset($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (isset($filters['from'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['from'])->startOfDay());
        }
        if (isset($filters['to'])) {
            // 当日分を含めるため、翌日の0時より前で絞る
            $query->where('created_at', '<', Carbon::parse($filters['to'])->addDay()->startOfDay());
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }
}
