<?php

namespace App\UseCases\Deal;

use App\Enums\DealStage;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Models\Deal;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ChangeDealStageAction
{
    public function __construct(
        private readonly DealRepositoryInterface $deals,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 版（409）→ 状態（422）（R1-006）。
     */
    public function __invoke(string $id, int $expectedVersion, DealStage $stage): Deal
    {
        return DB::transaction(function () use ($id, $expectedVersion, $stage): Deal {
            $deal = $this->deals->lockById($id);

            Gate::authorize('changeStage', $deal);

            if ($deal->lock_version !== $expectedVersion) {
                throw new ConflictException;
            }

            if (! $deal->isOpen()) {
                throw new BusinessRuleException('この商談は終了しています');
            }

            $before = $this->audit->snapshot($deal);
            $updated = $this->deals->updateWithLockVersion($deal, $expectedVersion, ['stage' => $stage]);
            $this->audit->stateChanged($updated, $before);

            return $this->deals->withRelations($updated);
        });
    }
}
