<?php

namespace App\UseCases\Deal;

use App\Enums\DealStage;
use App\Enums\LostReason;
use App\Enums\QuoteStatus;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Interfaces\Repositories\QuoteRepositoryInterface;
use App\Models\Deal;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class LoseDealAction
{
    public function __construct(
        private readonly DealRepositoryInterface $deals,
        private readonly QuoteRepositoryInterface $quotes,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 状態（422）。版つきの操作ではないため、取り直した最新の版で更新する。
     * 同じ商談の提出済みの見積も失注にする（商談 → 見積の順にロックする。ADR 4）。変えた見積ごとに操作履歴を残す。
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

            foreach ($this->quotes->lockSubmittedByDeal($deal->id) as $quote) {
                $quoteBefore = $this->audit->snapshot($quote);
                $lost = $this->quotes->updateWithLockVersion($quote, $quote->lock_version, ['status' => QuoteStatus::Lost]);
                $this->audit->stateChanged($lost, $quoteBefore);
            }

            return $this->deals->withRelations($updated);
        });
    }
}
