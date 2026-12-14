<?php

namespace App\UseCases\Activity;

use App\Interfaces\Repositories\ActivityRepositoryInterface;
use App\UseCases\Shared\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DeleteActivityAction
{
    public function __construct(
        private readonly ActivityRepositoryInterface $activities,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）。活動メモを参照する行はないため、そのまま削除する。
     */
    public function __invoke(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $activity = $this->activities->lockById($id);

            Gate::authorize('delete', $activity);

            $this->audit->deleted($activity);
            $this->activities->delete($activity);
        });
    }
}
