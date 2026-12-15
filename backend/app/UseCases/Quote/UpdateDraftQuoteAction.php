<?php

namespace App\UseCases\Quote;

use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Interfaces\Repositories\QuoteRepositoryInterface;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Support\Collection;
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
        // 商談の ID だけをロックの前に読む。トランザクションの中で先に読むと、以降の通常の読み取りがロック前の状態になる
        $dealId = $this->quotes->dealIdOf($id);

        return DB::transaction(function () use ($dealId, $id, $expectedVersion, $attributes): Quote {
            $deal = $this->deals->lockById($dealId);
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

            // 明細も履歴に残す。明細 ID は更新のたびに振り直されるため比べない
            $before = [...$this->audit->snapshot($quote), 'items' => $this->itemsForAudit($quote->items)];
            $updated = $this->quotes->updateWithLockVersion($quote, $expectedVersion, [
                'subject' => $attributes['subject'],
                'issue_date' => $attributes['issue_date'],
                'valid_until' => $attributes['valid_until'],
                'notes' => $attributes['notes'] ?? null,
                ...$resolved['totals'],
            ]);
            $this->quotes->replaceItems($updated, $resolved['items']);
            $this->audit->updated($updated, $before, ['items' => $this->itemsForAudit($updated->items()->get())]);

            return $this->quotes->withDetail($updated);
        });
    }

    /**
     * 履歴に残す明細（表示順。業務項目だけ）。
     *
     * @param  Collection<int, QuoteItem>  $items
     * @return list<array<string, mixed>>
     */
    private function itemsForAudit(Collection $items): array
    {
        return $items->sortBy('sort_order')->map(fn (QuoteItem $item): array => [
            'product_id' => $item->product_id,
            'name' => $item->name,
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
            'amount' => $item->amount,
        ])->values()->all();
    }
}
