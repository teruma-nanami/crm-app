<?php

namespace App\UseCases\Quote;

use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Interfaces\Repositories\QuoteRepositoryInterface;
use App\Models\Quote;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateDraftQuoteAction
{
    public function __construct(
        private readonly QuoteRepositoryInterface $quotes,
        private readonly DealRepositoryInterface $deals,
        private readonly QuoteItemResolver $items,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 商談 → 見積の順にロックし、判定の順は 権限（403）→ 版（409）→ 状態（422）（R1-006）。
     * 相手先・自社情報・番号は写し直さない（ADR 7）。
     *
     * @param  array<string, mixed>  $attributes  `subject`・`issue_date`・`valid_until`・`notes`・`items`
     */
    public function __invoke(string $id, int $expectedVersion, array $attributes): Quote
    {
        return DB::transaction(function () use ($id, $expectedVersion, $attributes): Quote {
            $deal = $this->deals->lockById($this->quotes->dealIdOf($id));
            $quote = $this->quotes->lockById($id);

            Gate::authorize('update', $quote);

            if ($quote->lock_version !== $expectedVersion) {
                throw new ConflictException;
            }

            if (! $deal->isOpen()) {
                throw new BusinessRuleException('この商談は終了しています');
            }
            if (! $quote->isDraft()) {
                throw new BusinessRuleException('下書きの見積だけ修正できます');
            }

            $resolved = $this->items->resolve($attributes['items'], $quote->items);

            $before = $this->audit->snapshot($quote);
            $updated = $this->quotes->updateWithLockVersion($quote, $expectedVersion, [
                'subject' => $attributes['subject'],
                'issue_date' => $attributes['issue_date'],
                'valid_until' => $attributes['valid_until'],
                'notes' => $attributes['notes'] ?? null,
                ...$resolved['totals'],
            ]);
            $this->quotes->replaceItems($updated, $resolved['items']);
            $this->audit->updated($updated, $before);

            return $this->quotes->withDetail($updated);
        });
    }
}
