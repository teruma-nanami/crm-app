<?php

namespace App\UseCases\Deal;

use App\Enums\DealStage;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Models\Deal;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReopenDealAction
{
    public function __construct(
        private readonly DealRepositoryInterface $deals,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403。管理者だけ）→ 状態（422。失注だけ）。見積の状態は戻さない。
     */
    public function __invoke(string $id, DealStage $stage): Deal
    {
        return DB::transaction(function () use ($id, $stage): Deal {
            $deal = $this->deals->lockById($id);

            Gate::authorize('reopen', $deal);

            if ($deal->stage !== DealStage::Lost) {
                throw new BusinessRuleException('失注の商談だけ取り消せます');
            }

            $before = $this->audit->snapshot($deal);
            $updated = $this->deals->updateWithLockVersion($deal, $deal->lock_version, [
                'stage' => $stage,
                'lost_reason' => null,
                'lost_note' => null,
                'closed_on' => null,
            ]);
            $this->audit->stateChanged($updated, $before);

            return $this->deals->withRelations($updated);
        });
    }
}
