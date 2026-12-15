<?php

namespace App\UseCases\Quote;

use App\Enums\DocumentType;
use App\Enums\QuoteStatus;
use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Interfaces\Repositories\CompanySettingRepositoryInterface;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Interfaces\Repositories\DocumentSequenceRepositoryInterface;
use App\Interfaces\Repositories\QuoteRepositoryInterface;
use App\Models\Quote;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use App\UseCases\Shared\RelationGuard;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateQuoteAction
{
    public function __construct(
        private readonly QuoteRepositoryInterface $quotes,
        private readonly DealRepositoryInterface $deals,
        private readonly CompanyRepositoryInterface $companies,
        private readonly CompanySettingRepositoryInterface $settings,
        private readonly DocumentSequenceRepositoryInterface $sequences,
        private readonly QuoteItemResolver $items,
        private readonly RelationGuard $guard,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、商談のロック → 権限（403。今の商談の担当営業）→ 状態・関連（422）。
     * 相手先・自社情報は作成時の値を写し、番号は商談 → 商品 → 採番の順のロックの最後に振る（ADR 4）。
     * 番号の年は `$now`（省略時は今）の年。
     *
     * @param  array<string, mixed>  $attributes  `subject`・`issue_date`・`valid_until`・`notes`・`items`
     */
    public function __invoke(string $dealId, array $attributes, ?CarbonInterface $now = null): Quote
    {
        return DB::transaction(function () use ($dealId, $attributes, $now): Quote {
            $deal = $this->deals->lockById($dealId);

            Gate::authorize('createQuote', $deal);

            if (! $deal->isOpen()) {
                throw new BusinessRuleException('この商談は終了しています');
            }

            $company = $this->companies->lockById($deal->company_id);
            $this->guard->assertNotArchived($company, $deal->contact_id, $deal->id);

            $resolved = $this->items->resolve($attributes['items'], new Collection);

            $year = ($now ?? now())->year;
            $number = DocumentType::Quote->formatNumber($year, $this->sequences->next(DocumentType::Quote, $year));

            $quote = $this->quotes->create([
                'number' => $number,
                'base_number' => $number,
                'version' => 1,
                'deal_id' => $deal->id,
                'company_id' => $deal->company_id,
                'owner_id' => $deal->owner_id,
                'status' => QuoteStatus::Draft,
                'subject' => $attributes['subject'],
                'issue_date' => $attributes['issue_date'],
                'valid_until' => $attributes['valid_until'],
                'notes' => $attributes['notes'] ?? null,
                ...$resolved['totals'],
                ...$this->companies->customerSnapshot($deal->company_id),
                'issuer_snapshot' => $this->settings->issuerSnapshot(),
            ], $resolved['items']);
            $this->audit->created($quote);

            return $quote;
        });
    }
}
