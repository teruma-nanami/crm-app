<?php

namespace App\UseCases\Deal;

use App\Enums\DealStage;
use App\Enums\LostReason;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Models\Deal;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LoseDealAction
{
    public function __construct(
        private readonly DealRepositoryInterface $deals,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 状態（422）。版つきの操作ではないため、取り直した最新の版で更新する。
     * 同じ商談の提出済みの見積を失注にする処理は、見積の表ができる Issue（#11）で、ここへ追加する。
     */
    public function __invoke(string $id, LostReason $reason, ?string $note): Deal
    {
        return DB::transaction(function () use ($id, $reason, $note): Deal {
            $deal = $this->deals->lockById($id);

            Gate::authorize('lose', $deal);

            if (! $deal->isOpen()) {
                throw new BusinessRuleException('この商談は終了しています');
            }

            $before = $this->audit->snapshot($deal);
            $updated = $this->deals->updateWithLockVersion($deal, $deal->lock_version, [
                'stage' => DealStage::Lost,
                'lost_reason' => $reason,
                'lost_note' => $note,
                'closed_on' => now()->toDateString(),
            ]);
            $this->audit->stateChanged($updated, $before);

            return $this->deals->withRelations($updated);
        });
    }
}
