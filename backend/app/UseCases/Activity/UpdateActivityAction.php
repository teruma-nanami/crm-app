<?php

namespace App\UseCases\Activity;

use App\Interfaces\Repositories\ActivityRepositoryInterface;
use App\Models\Activity;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\ConflictException;
use App\UseCases\Shared\RelationGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateActivityAction
{
    public function __construct(
        private readonly ActivityRepositoryInterface $activities,
        private readonly RelationGuard $guard,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 版（409）→ 関連（422）（R1-006）。企業は変えられない。
     * 担当者を変えるときだけ、新しい担当者を検証する。
     *
     * @param  array<string, mixed>  $attributes  `contact_id`・`type`・`occurred_at`・`content`
     */
    public function __invoke(int $id, int $expectedVersion, array $attributes): Activity
    {
        return DB::transaction(function () use ($id, $expectedVersion, $attributes): Activity {
            $activity = $this->activities->lockById($id);

            Gate::authorize('update', $activity);

            if ($activity->lock_version !== $expectedVersion) {
                throw new ConflictException;
            }

            $contactId = $attributes['contact_id'] ?? null;
            if ($contactId !== null && $contactId !== $activity->contact_id) {
                $this->guard->assertNotArchived(null, $contactId);
                $this->guard->assertSameCompany($activity->company_id, $contactId);
            }

            $before = $this->audit->snapshot($activity);
            $updated = $this->activities->updateWithLockVersion($activity, $expectedVersion, $attributes);
            $this->audit->updated($updated, $before);

            return $this->activities->withRelations($updated);
        });
    }
}
