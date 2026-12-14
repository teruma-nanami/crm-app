<?php

namespace App\UseCases\Activity;

use App\Interfaces\Repositories\ActivityRepositoryInterface;
use App\Interfaces\Repositories\DealRepositoryInterface;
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
        private readonly DealRepositoryInterface $deals,
        private readonly RelationGuard $guard,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 版（409）→ 関連（422）（R1-006）。企業は変えられない。
     *
     *
     * @param  array<string, mixed>  $attributes  `contact_id`・`deal_id`・`type`・`occurred_at`・`content`
     */
    public function __invoke(int $id, int $expectedVersion, array $attributes): Activity
    {
        return DB::transaction(function () use ($id, $expectedVersion, $attributes): Activity {
            $activity = $this->activities->lockById($id);

            Gate::authorize('update', $activity);

            if ($activity->lock_version !== $expectedVersion) {
                throw new ConflictException;
            }

            // 担当者・商談を変えるときだけ、新しいものを検証する
            $contactId = $attributes['contact_id'] ?? null;
            $dealId = $attributes['deal_id'] ?? null;
            $newContactId = $contactId !== $activity->contact_id ? $contactId : null;
            $newDealId = $dealId !== $activity->deal_id ? $dealId : null;
            if ($newContactId !== null || $newDealId !== null) {
                // ロックの順番は 商談 → 担当者（商談の更新と逆順にならないようにする）
                if ($newDealId !== null) {
                    $this->deals->lockById($newDealId);
                }
                $this->guard->assertNotArchived(null, $newContactId, $newDealId);
                $this->guard->assertSameCompany($activity->company_id, $newContactId, $newDealId);
            }

            $before = $this->audit->snapshot($activity);
            $updated = $this->activities->updateWithLockVersion($activity, $expectedVersion, $attributes);
            $this->audit->updated($updated, $before);

            return $this->activities->withRelations($updated);
        });
    }
}
