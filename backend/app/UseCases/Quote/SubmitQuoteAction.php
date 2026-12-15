<?php

namespace App\UseCases\Quote;

use App\Enums\DealStage;
use App\Enums\QuoteStatus;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Interfaces\Repositories\QuoteRepositoryInterface;
use App\Models\Quote;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SubmitQuoteAction
{
    /** 提出すると「見積提出」へ進む商談のステージ（初回接触〜提案） */
    private const STAGES_BEFORE_SUBMISSION = [DealStage::FirstContact, DealStage::Hearing, DealStage::Proposal];

    public function __construct(
        private readonly QuoteRepositoryInterface $quotes,
        private readonly DealRepositoryInterface $deals,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 商談 → 見積の順にロックし、判定の順は 権限（403）→ 版（409）→ 状態（422）。
     * 商談のステージが初回接触〜提案なら見積提出へ進める（交渉などはそのまま）。
     */
    public function __invoke(string $id, int $expectedVersion): Quote
    {
        // 商談の ID だけをロックの前に読む。トランザクションの中で先に読むと、以降の通常の読み取りがロック前の状態になる
        $dealId = $this->quotes->dealIdOf($id);

        return DB::transaction(function () use ($dealId, $id, $expectedVersion): Quote {
            $deal = $this->deals->lockById($dealId);
            $quote = $this->quotes->lockById($id);

            Gate::authorize('submit', $quote);

            if ($quote->lock_version !== $expectedVersion) {
                throw new ConflictException;
            }

            if (! $deal->isOpen()) {
                throw new BusinessRuleException('この商談は終了しています');
            }
            if (! $quote->isDraft()) {
                throw new BusinessRuleException('下書きの見積だけ提出できます');
            }

            $before = $this->audit->snapshot($quote);
            $updated = $this->quotes->updateWithLockVersion($quote, $expectedVersion, ['status' => QuoteStatus::Submitted]);
            $this->audit->stateChanged($updated, $before);

            if (in_array($deal->stage, self::STAGES_BEFORE_SUBMISSION, true)) {
                $dealBefore = $this->audit->snapshot($deal);
                $advanced = $this->deals->updateWithLockVersion($deal, $deal->lock_version, ['stage' => DealStage::QuoteSubmitted]);
                $this->audit->stateChanged($advanced, $dealBefore);
            }

            return $this->quotes->withDetail($updated);
        });
    }
}
