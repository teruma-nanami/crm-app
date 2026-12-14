<?php

namespace App\UseCases\Deal;

use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Models\Deal;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UnarchiveDealAction
{
    public function __construct(
        private readonly DealRepositoryInterface $deals,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 状態（422）。`lock_version` を1進める。
     */
    public function __invoke(string $id): Deal
    {
        return DB::transaction(function () use ($id): Deal {
            $deal = $this->deals->lockById($id);

            Gate::authorize('unarchive', $deal);

            if (! $deal->isArchived()) {
                throw new BusinessRuleException('アーカイブされていません');
            }

            $before = $this->audit->snapshot($deal);
            $updated = $this->deals->updateWithLockVersion($deal, $deal->lock_version, ['archived_at' => null]);
            $this->audit->stateChanged($updated, $before);

            return $this->deals->withRelations($updated);
        });
    }
}
