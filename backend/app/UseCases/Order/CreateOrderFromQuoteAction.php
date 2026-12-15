<?php

namespace App\UseCases\Order;

use App\Enums\DealStage;
use App\Enums\DocumentType;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\StockMovementType;
use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Interfaces\Repositories\CompanySettingRepositoryInterface;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Interfaces\Repositories\DocumentSequenceRepositoryInterface;
use App\Interfaces\Repositories\OrderRepositoryInterface;
use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Interfaces\Repositories\QuoteRepositoryInterface;
use App\Models\Deal;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\User;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\ConcurrencyProbe;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use App\UseCases\Stock\StockMovementApplier;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateOrderFromQuoteAction
{
    public function __construct(
        private readonly QuoteRepositoryInterface $quotes,
        private readonly DealRepositoryInterface $deals,
        private readonly OrderRepositoryInterface $orders,
        private readonly ProductRepositoryInterface $products,
        private readonly CompanyRepositoryInterface $companies,
        private readonly CompanySettingRepositoryInterface $settings,
        private readonly DocumentSequenceRepositoryInterface $sequences,
        private readonly StockMovementApplier $applier,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 商談 → 同じ商談の全見積（ID 昇順）→ 明細の商品（ID 昇順）→ 採番の順にロックする（ADR 4）。
     * 判定の順は 権限（403）→ 状態（422）→ 在庫（422）。版つきの操作ではない。
     * 受注日と番号の年は `$now`（省略時は今）。相手先・自社情報は受注の作成時の値を写す。
     */
    public function __invoke(string $quoteId, ?CarbonInterface $now = null): Order
    {
        $now = ($now ?? now())->toImmutable();
        // 商談の ID だけをロックの前に読む。トランザクションの中で先に読むと、以降の通常の読み取りがロック前の状態になる
        $dealId = $this->quotes->dealIdOf($quoteId);

        try {
            return DB::transaction(fn (): Order => $this->create($dealId, $quoteId, $now));
        } catch (UniqueConstraintViolationException $e) {
            // ロックで防げない経路の最後の守り（orders.quote_id の一意制約）
            if (str_contains($e->getMessage(), 'quote_id')) {
                throw new BusinessRuleException('この見積は既に受注済みです');
            }

            throw $e;
        }
    }

    private function create(string $dealId, string $quoteId, CarbonImmutable $now): Order
    {
        ConcurrencyProbe::reach('order.before-deal-lock');
        $deal = $this->deals->lockById($dealId);
        $dealQuotes = $this->quotes->lockAllByDeal($dealId);
        $quote = $dealQuotes->firstWhere('id', $quoteId);
        assert($quote instanceof Quote);

        Gate::authorize('order', $quote);

        if (! $deal->isOpen()) {
            throw new BusinessRuleException('この商談は終了しています');
        }
        if ($quote->status === QuoteStatus::Ordered) {
            throw new BusinessRuleException('この見積は既に受注済みです');
        }
        if ($quote->status !== QuoteStatus::Submitted) {
            throw new BusinessRuleException('この見積は受注にできません');
        }

        ConcurrencyProbe::reach('stock.before-product-lock');
        $products = $this->products->lockByIds(array_values(array_unique(array_filter($quote->items->pluck('product_id')->all()))));
        $required = $this->requiredQuantities($quote, $products);
        $this->assertStockIsEnough($required, $products->all());

        $year = $now->year;
        $order = $this->orders->create([
            'number' => DocumentType::Order->formatNumber($year, $this->sequences->next(DocumentType::Order, $year)),
            'quote_id' => $quote->id,
            'deal_id' => $deal->id,
            'company_id' => $quote->company_id,
            'owner_id' => $quote->owner_id,
            'status' => OrderStatus::Ordered,
            'ordered_on' => $now->toDateString(),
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
        $this->audit->created($order);

        foreach ($required as $productId => $quantity) {
            $this->applier->apply($products[$productId], -$quantity, StockMovementType::Order, $order->id, null, $this->actor(), $now);
        }

        $this->closeQuotesAndDeal($deal, $dealQuotes, $quote, $now);

        return $order;
    }

    /**
     * 商品ごとの必要数（同じ商品の行は合計する）。商品の ID の昇順。自由入力の行は在庫に関係しない。
     * 明細の ID は照合順序で大文字・小文字が違うことがあるため、マスタの ID（ロックした商品のキー）に解決して合計する。
     *
     * @param  SupportCollection<string, Product>  $products  ロック済みの商品（マスタの ID がキー）
     * @return array<string, int>
     */
    private function requiredQuantities(Quote $quote, SupportCollection $products): array
    {
        $masterIds = $products->keys()->mapWithKeys(fn (string $id): array => [strtolower($id) => $id]);
        $required = [];
        foreach ($quote->items as $item) {
            if ($item->product_id !== null) {
                $masterId = $masterIds[strtolower($item->product_id)];
                $required[$masterId] = ($required[$masterId] ?? 0) + $item->quantity;
            }
        }
        ksort($required);

        return $required;
    }

    /**
     * 在庫が足りない商品をすべて集め、1つでもあれば何も変えずに 422 にする。
     *
     * @param  array<string, int>  $required
     * @param  array<string, Product>  $products
     */
    private function assertStockIsEnough(array $required, array $products): void
    {
        $shortages = [];
        foreach ($required as $productId => $quantity) {
            $product = $products[$productId];
            if ($product->stock_quantity < $quantity) {
                $shortages[] = "{$product->name}（在庫 {$product->stock_quantity}／必要 {$quantity}）";
            }
        }

        if ($shortages !== []) {
            throw new BusinessRuleException('在庫が不足しています', ['items' => $shortages]);
        }
    }

    /**
     * 見積を受注、同じ商談のほかの提出済みの見積を失注、商談を受注にし、変えた行ごとに操作履歴を残す。
     *
     * @param  Collection<int, Quote>  $dealQuotes  同じ商談の全見積（ロック済み）
     */
    private function closeQuotesAndDeal(Deal $deal, Collection $dealQuotes, Quote $ordered, CarbonImmutable $now): void
    {
        foreach ($dealQuotes as $quote) {
            $status = match (true) {
                $quote->id === $ordered->id => QuoteStatus::Ordered,
                $quote->status === QuoteStatus::Submitted => QuoteStatus::Lost,
                default => null,
            };
            if ($status === null) {
                continue;
            }

            $before = $this->audit->snapshot($quote);
            $updated = $this->quotes->updateWithLockVersion($quote, $quote->lock_version, ['status' => $status]);
            $this->audit->stateChanged($updated, $before);
        }

        $dealBefore = $this->audit->snapshot($deal);
        $won = $this->deals->updateWithLockVersion($deal, $deal->lock_version, [
            'stage' => DealStage::Won,
            'closed_on' => $now->toDateString(),
        ]);
        $this->audit->stateChanged($won, $dealBefore);
    }

    private function actor(): User
    {
        $user = Auth::user();
        assert($user instanceof User);

        return $user;
    }
}
