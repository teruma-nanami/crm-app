<?php

namespace App\UseCases\Quote;

use App\Enums\QuoteStatus;
use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Interfaces\Repositories\CompanySettingRepositoryInterface;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Interfaces\Repositories\QuoteRepositoryInterface;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReviseQuoteAction
{
    public function __construct(
        private readonly QuoteRepositoryInterface $quotes,
        private readonly DealRepositoryInterface $deals,
        private readonly CompanyRepositoryInterface $companies,
        private readonly CompanySettingRepositoryInterface $settings,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 商談 → 見積の順にロックし、判定の順は 権限（403）→ 状態（422）。版つきの操作ではない。
     * 元の版を旧版にし、明細・件名・備考・発行日・有効期限を複製した下書きを作る。
     * 相手先・自社情報は新しく写し直し、担当営業は元の版を引き継ぐ（R1-013）。
     */
    public function __invoke(string $id): Quote
    {
        // 商談の ID だけをロックの前に読む。トランザクションの中で先に読むと、以降の通常の読み取りがロック前の状態になる
        $dealId = $this->quotes->dealIdOf($id);

        return DB::transaction(function () use ($dealId, $id): Quote {
            $deal = $this->deals->lockById($dealId);
            $quote = $this->quotes->lockById($id);

            Gate::authorize('revise', $quote);

            if (! $deal->isOpen()) {
                throw new BusinessRuleException('この商談は終了しています');
            }
            if ($quote->status !== QuoteStatus::Submitted) {
                throw new BusinessRuleException('提出済みの見積だけ新しい版にできます');
            }

            $before = $this->audit->snapshot($quote);
            $superseded = $this->quotes->updateWithLockVersion($quote, $quote->lock_version, ['status' => QuoteStatus::Superseded]);
            $this->audit->stateChanged($superseded, $before);

            $version = $quote->version + 1;
            $revised = $this->quotes->create([
                'number' => "{$quote->base_number}-{$version}",
                'base_number' => $quote->base_number,
                'version' => $version,
                'deal_id' => $quote->deal_id,
                'company_id' => $quote->company_id,
                'owner_id' => $quote->owner_id,
                'status' => QuoteStatus::Draft,
                'subject' => $quote->subject,
                'issue_date' => $quote->issue_date->toDateString(),
                'valid_until' => $quote->valid_until->toDateString(),
                'notes' => $quote->notes,
                'subtotal' => $quote->subtotal,
                'tax_rate' => $quote->tax_rate,
                'tax_amount' => $quote->tax_amount,
                'total' => $quote->total,
                ...$this->companies->customerSnapshot($quote->company_id),
                'issuer_snapshot' => $this->settings->issuerSnapshot(),
            ], $quote->items->map(fn (QuoteItem $item): array => [
                'sort_order' => $item->sort_order,
                'product_id' => $item->product_id,
                'name' => $item->name,
                'product_code' => $item->product_code,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'amount' => $item->amount,
            ])->all());
            $this->audit->created($revised);

            return $revised;
        });
    }
}
