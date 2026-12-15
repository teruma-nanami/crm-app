<?php

namespace Tests\Feature\Order;

use App\Enums\CompanyStatus;
use App\Enums\DealStage;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Deal;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\StockMovement;
use App\Models\User;
use App\UseCases\Order\CreateOrderFromQuoteAction;
use Tests\Feature\ConcurrentTestCase;

class OrderConcurrencyTest extends ConcurrentTestCase
{
    private function sales(string $email = 'sales@example.com'): User
    {
        return User::factory()->create(['email' => $email, 'role' => UserRole::Sales]);
    }

    private function product(string $code, int $stock): Product
    {
        $product = new Product(['code' => $code, 'name' => "商品{$code}", 'unit_price' => 1000, 'reorder_point' => 0]);
        $product->forceFill(['stock_quantity' => $stock])->save();

        return $product->refresh();
    }

    private function deal(User $owner, string $name = '商談'): Deal
    {
        $company = Company::query()->create(['name' => "{$name}社", 'status' => CompanyStatus::Prospect, 'owner_id' => $owner->id]);

        return Deal::query()->create([
            'company_id' => $company->id, 'owner_id' => $owner->id, 'name' => $name, 'amount' => 0, 'stage' => DealStage::QuoteSubmitted,
        ]);
    }

    /**
     * 提出済みの見積を作る。
     *
     * @param  array<string, int>  $quantities  商品の ID => 数量
     */
    private function submittedQuote(Deal $deal, array $quantities, string $number): Quote
    {
        $quote = Quote::query()->create([
            'number' => $number,
            'base_number' => $number,
            'version' => 1,
            'deal_id' => $deal->id,
            'company_id' => $deal->company_id,
            'owner_id' => $deal->owner_id,
            'status' => QuoteStatus::Submitted,
            'subject' => '件名',
            'issue_date' => now()->toDateString(),
            'valid_until' => now()->addDays(30)->toDateString(),
            'subtotal' => 0,
            'tax_rate' => 10,
            'tax_amount' => 0,
            'total' => 0,
            'customer_name' => '会社',
            'issuer_snapshot' => ['name' => '自社'],
        ]);
        $order = 0;
        foreach ($quantities as $productId => $quantity) {
            $quote->items()->create([
                'sort_order' => ++$order, 'product_id' => $productId, 'name' => '明細', 'quantity' => $quantity, 'unit_price' => 1000, 'amount' => $quantity * 1000,
            ]);
        }

        return $quote;
    }

    /**
     * 履歴をたどると在庫の変化と合い、最後の履歴が現在の在庫になっていること。
     */
    private function assertMovementsConsistent(Product $product, int $initial): void
    {
        $quantity = $initial;
        foreach (StockMovement::query()->where('product_id', $product->id)->orderBy('id')->get() as $movement) {
            $quantity += $movement->quantity_change;
            $this->assertSame($quantity, $movement->quantity_after);
        }
        $this->assertSame($quantity, $product->refresh()->stock_quantity);
    }

    // TC-105a
    public function test_同じ見積を同時に受注にしても受注は1件で在庫は1回だけ減る(): void
    {
        $sales = $this->sales();
        $product = $this->product('A', 10);
        $quote = $this->submittedQuote($this->deal($sales), [$product->id => 3], 'Q-1');
        $call = ['method' => 'POST', 'uri' => "/api/quotes/{$quote->id}/order", 'actor' => $sales->id];

        $responses = $this->callConcurrently([$call, $call], ['order.before-deal-lock']);

        $statuses = array_column($responses, 'status');
        sort($statuses);
        $this->assertSame([201, 422], $statuses);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(7, $product->refresh()->stock_quantity);
        $this->assertSame(1, StockMovement::query()->where('type', StockMovementType::Order)->count());
    }

    // TC-106
    public function test_別々の商談の見積を同時に受注にしても在庫が合う(): void
    {
        $sales = $this->sales();
        $product = $this->product('A', 5);
        $x = $this->submittedQuote($this->deal($sales, '商談X'), [$product->id => 3], 'Q-X');
        $y = $this->submittedQuote($this->deal($sales, '商談Y'), [$product->id => 3], 'Q-Y');

        $responses = $this->callConcurrently([
            ['method' => 'POST', 'uri' => "/api/quotes/{$x->id}/order", 'actor' => $sales->id],
            ['method' => 'POST', 'uri' => "/api/quotes/{$y->id}/order", 'actor' => $sales->id],
        ], ['stock.before-product-lock']);

        $statuses = array_column($responses, 'status');
        sort($statuses);
        $this->assertSame([201, 422], $statuses);
        $failed = collect($responses)->firstWhere('status', 422);
        $this->assertSame('在庫が不足しています', $failed['body']['message']);
        $this->assertSame(2, $product->refresh()->stock_quantity);
        $this->assertSame(1, StockMovement::query()->where('type', StockMovementType::Order)->count());
        $this->assertSame(1, Order::query()->count());
    }

    // TC-193
    public function test_同じ商談の別の見積を同時に受注にしても1件だけ成功する(): void
    {
        $sales = $this->sales();
        $deal = $this->deal($sales);
        $a = $this->product('A', 10);
        $b = $this->product('B', 10);
        $x = $this->submittedQuote($deal, [$a->id => 1], 'Q-X');
        $y = $this->submittedQuote($deal, [$b->id => 1], 'Q-Y');

        $responses = $this->callConcurrently([
            ['method' => 'POST', 'uri' => "/api/quotes/{$x->id}/order", 'actor' => $sales->id],
            ['method' => 'POST', 'uri' => "/api/quotes/{$y->id}/order", 'actor' => $sales->id],
        ], ['order.before-deal-lock']);

        $statuses = array_column($responses, 'status');
        sort($statuses);
        $this->assertSame([201, 422], $statuses);
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(DealStage::Won, $deal->refresh()->stage);
        $this->assertEqualsCanonicalizing(
            [QuoteStatus::Ordered, QuoteStatus::Lost],
            [$x->refresh()->status, $y->refresh()->status],
        );
        $this->assertSame(1, StockMovement::query()->count());
    }

    // TC-196
    public function test_入庫と受注を同時に行っても在庫と履歴が食い違わない(): void
    {
        $sales = $this->sales();
        $product = $this->product('A', 10);
        $quote = $this->submittedQuote($this->deal($sales), [$product->id => 3], 'Q-1');

        $responses = $this->callConcurrently([
            ['method' => 'POST', 'uri' => "/api/products/{$product->id}/stock-in", 'actor' => $sales->id, 'body' => ['quantity' => 5]],
            ['method' => 'POST', 'uri' => "/api/quotes/{$quote->id}/order", 'actor' => $sales->id],
        ], ['stock.before-product-lock']);

        $this->assertSame([200, 201], array_column($responses, 'status'));
        $this->assertSame(2, StockMovement::query()->count());
        $this->assertMovementsConsistent($product, 10);
        $this->assertSame(12, $product->refresh()->stock_quantity);
    }

    // R1-014
    public function test_複数の商品を含む受注のキャンセルと別の受注を同時に行っても在庫が合う(): void
    {
        $sales = $this->sales();
        $a = $this->product('A', 5);
        $b = $this->product('B', 5);
        $first = $this->submittedQuote($this->deal($sales, '商談1'), [$a->id => 3, $b->id => 2], 'Q-1');
        $second = $this->submittedQuote($this->deal($sales, '商談2'), [$b->id => 3, $a->id => 3], 'Q-2');
        $this->actingAs($sales);
        $firstOrder = app(CreateOrderFromQuoteAction::class)($first->id);
        $this->assertSame([2, 3], [$a->refresh()->stock_quantity, $b->refresh()->stock_quantity]);

        $responses = $this->callConcurrently([
            ['method' => 'POST', 'uri' => "/api/orders/{$firstOrder->id}/cancel", 'actor' => $sales->id],
            ['method' => 'POST', 'uri' => "/api/quotes/{$second->id}/order", 'actor' => $sales->id],
        ], ['stock.before-product-lock']);

        $this->assertSame(200, $responses[0]['status']);
        $this->assertSame(OrderStatus::Cancelled, $firstOrder->refresh()->status);
        // 先にキャンセルされれば2件目は成功し、先に受注にすると在庫不足になる。どちらでも在庫と履歴は合う
        if ($responses[1]['status'] === 201) {
            $this->assertSame([2, 2], [$a->refresh()->stock_quantity, $b->refresh()->stock_quantity]);
        } else {
            $this->assertSame(422, $responses[1]['status']);
            $this->assertSame([5, 5], [$a->refresh()->stock_quantity, $b->refresh()->stock_quantity]);
        }
        $this->assertMovementsConsistent($a, 5);
        $this->assertMovementsConsistent($b, 5);
    }
}
