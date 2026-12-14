<?php

namespace App\UseCases\Deal;

use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Models\Deal;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use App\UseCases\Shared\Exceptions\ConflictException;
use App\UseCases\Shared\RelationGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateDealAction
{
    public function __construct(
        private readonly DealRepositoryInterface $deals,
        private readonly CompanyRepositoryInterface $companies,
        private readonly RelationGuard $guard,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 版（409）→ 状態・関連（422）（R1-006）。
     * 企業を変えられるのは、活動メモなどの参照が1件もない場合だけ（R1-008）。
     * 企業・担当者を変えるときだけ、新しいものを検証する。
     *
     * @param  array<string, mixed>  $attributes  `company_id`・`contact_id`・`owner_id`（任意）・`name`・`amount`・`expected_close_date`・`stage`
     */
    public function __invoke(string $id, int $expectedVersion, array $attributes): Deal
    {
        return DB::transaction(function () use ($id, $expectedVersion, $attributes): Deal {
            $deal = $this->deals->lockById($id);

            Gate::authorize('update', $deal);

            if ($deal->lock_version !== $expectedVersion) {
                throw new ConflictException;
            }

            if (! $deal->isOpen()) {
                throw new BusinessRuleException('この商談は終了しています');
            }

            $this->guardRelations($deal, $attributes);

            $before = $this->audit->snapshot($deal);
            $updated = $this->deals->updateWithLockVersion($deal, $expectedVersion, $attributes);
            $this->audit->updated($updated, $before);

            return $this->deals->withRelations($updated);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function guardRelations(Deal $deal, array $attributes): void
    {
        $companyId = (string) $attributes['company_id'];
        $contactId = $attributes['contact_id'] ?? null;

        $companyChanged = $companyId !== $deal->company_id;
        if ($companyChanged) {
            if (array_sum($this->deals->referenceCounts($deal)) > 0) {
                $message = '関連するデータがあるため企業を変更できません';
                throw new BusinessRuleException($message, ['company_id' => [$message]]);
            }
            $this->guard->assertNotArchived($this->companies->lockById($companyId));
        }

        // 企業が変わるときは、残す担当者も新しい企業のものか確かめる
        $contactToCheck = $companyChanged || $contactId !== $deal->contact_id ? $contactId : null;
        if ($contactToCheck !== null) {
            $this->guard->assertNotArchived(null, $contactToCheck);
            $this->guard->assertSameCompany($companyId, $contactToCheck);
        }
    }
}
