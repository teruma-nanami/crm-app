<?php

namespace Tests\Feature\Order;

use App\Enums\AuditAction;
use App\Enums\DealStage;
use App\Enums\NotificationType;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Interfaces\Repositories\AppNotificationRepositoryInterface;
use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanySetting;
use App\Models\Deal;
use App\Models\Order;
use App\Models\Quote;
use App\Models\StockMovement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OrderTest extends OrderTestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // TC-099・TC-100
    public function test_提出済みの見積を受注にすると在庫が減り履歴が残る(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [$sales, $deal, $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3), $this->freeItem(1, 5000)]);

        $response = $this->postJson("/api/quotes/{$quoteId}/order")
            ->assertCreated()
            ->assertJsonPath('data.number', 'O-'.now()->year.'-0001')
            ->assertJsonPath('data.status', OrderStatus::Ordered->value)
            ->assertJsonPath('data.ordered_on', now()->toDateString())
            ->assertJsonPath('data.subtotal', 8000)
            ->assertJsonPath('data.tax_amount', 800)
            ->assertJsonPath('data.total', 8800)
            ->assertJsonPath('data.owner.id', $sales->id)
            ->assertJsonPath('data.quote.id', $quoteId)
            ->assertJsonPath('data.deal.id', $deal->id)
            ->assertJsonPath('data.company.id', $deal->company_id)
            ->assertJsonPath('data.items.0.name', '商品A')
            ->assertJsonPath('data.items.1.product_id', null)
            ->assertJsonPath('data.can.cancel', true);
        $orderId = $response->json('data.id');

        $this->assertSame(7, $product->refresh()->stock_quantity);
        // 自由入力の行は在庫に関係しないため、履歴は商品Aの1行だけ
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::Order->value,
            'quantity_change' => -3,
            'quantity_after' => 7,
            'order_id' => $orderId,
            'user_id' => $sales->id,
        ]);
        $this->assertSame(QuoteStatus::Ordered, Quote::query()->findOrFail($quoteId)->status);
        $deal->refresh();
        $this->assertSame(DealStage::Won, $deal->stage);
        $this->assertSame(now()->toDateString(), $deal->closed_on?->toDateString());
        $this->assertDatabaseCount('order_items', 2);

        // TC-023 系：受注・見積・商談の変更が操作履歴に残る
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'order', 'auditable_id' => $orderId, 'action' => AuditAction::Created->value, 'user_id' => $sales->id]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'quote', 'auditable_id' => $quoteId, 'action' => AuditAction::StateChanged->value]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'deal', 'auditable_id' => $deal->id, 'action' => AuditAction::StateChanged->value]);
    }

    // TC-101
    public function test_在庫が足りないと受注にできず何も変わらない(): void
    {
        $product = $this->stockedProduct(stock: 2, reorderPoint: 5);
        [, $deal, $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);
        $auditCount = AuditLog::query()->count();

        $this->postJson("/api/quotes/{$quoteId}/order")
            ->assertStatus(422)
            ->assertJsonPath('message', '在庫が不足しています')
            ->assertJsonPath('errors.items', ['商品A（在庫 2／必要 3）']);

        $this->assertSame(2, $product->refresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('app_notifications', 0);
        $this->assertSame($auditCount, AuditLog::query()->count());
        $this->assertSame(QuoteStatus::Submitted, Quote::query()->findOrFail($quoteId)->status);
        $this->assertSame(DealStage::QuoteSubmitted, $deal->refresh()->stage);
    }

    // TC-102
    public function test_足りない商品をすべて表示し足りる商品の在庫も変えない(): void
    {
        $a = $this->stockedProduct('P-A', '商品A', 1);
        $b = $this->stockedProduct('P-B', '商品B', 0);
        $c = $this->stockedProduct('P-C', '商品C', 100);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($a, 2), $this->productItem($b, 1), $this->productItem($c, 5)]);

        $response = $this->postJson("/api/quotes/{$quoteId}/order")->assertStatus(422);

        $this->assertEqualsCanonicalizing(
            ['商品A（在庫 1／必要 2）', '商品B（在庫 0／必要 1）'],
            $response->json('errors.items'),
        );
        $this->assertSame(100, $c->refresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    // TC-103
    public function test_在庫とちょうど同じ数量なら受注にできる(): void
    {
        $product = $this->stockedProduct(stock: 3);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);

        $this->postJson("/api/quotes/{$quoteId}/order")->assertCreated();

        $this->assertSame(0, $product->refresh()->stock_quantity);
    }

    // TC-104
    public function test_同じ商品が複数行ある見積は合計で在庫を比べる(): void
    {
        $product = $this->stockedProduct(stock: 2);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 2), $this->productItem($product, 1)]);

        $this->postJson("/api/quotes/{$quoteId}/order")
            ->assertStatus(422)
            ->assertJsonPath('errors.items', ['商品A（在庫 2／必要 3）']);

        $this->assertSame(2, $product->refresh()->stock_quantity);
    }

    public function test_明細の商品_i_dの大文字小文字が違っても合計数量で受注にできる(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 2), $this->productItem($product, 1)]);
        // 照合順序が大文字・小文字を区別しない DB で、表記の違う ID が保存された状態を作る
        DB::table('quote_items')->where('quote_id', $quoteId)->orderBy('id')->limit(1)->update(['product_id' => strtoupper($product->id)]);

        $this->orderQuote($quoteId);

        $this->assertSame(7, $product->refresh()->stock_quantity);
        $this->assertSame(1, StockMovement::query()->where('product_id', $product->id)->where('type', StockMovementType::Order->value)->count());
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'type' => StockMovementType::Order->value, 'quantity_change' => -3, 'quantity_after' => 7]);
    }

    // TC-105
    public function test_受注にした見積をもう一度受注にしても受注は1件で在庫は1回だけ減る(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);
        $this->orderQuote($quoteId);

        $this->postJson("/api/quotes/{$quoteId}/order")
            ->assertStatus(422)
            ->assertJsonPath('message', 'この商談は終了しています');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(7, $product->refresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    // TC-092
    public function test_旧版の見積は受注にできない(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [, $deal, $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);
        $this->postJson("/api/quotes/{$quoteId}/revise")->assertCreated();

        $this->postJson("/api/quotes/{$quoteId}/order")
            ->assertStatus(422)
            ->assertJsonPath('message', 'この見積は受注にできません');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $product->refresh()->stock_quantity);
        $this->assertTrue($deal->refresh()->isOpen());
    }

    public function test_下書きの見積は受注にできない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $quoteId = $this->createQuoteVia($deal);

        $this->postJson("/api/quotes/{$quoteId}/order")
            ->assertStatus(422)
            ->assertJsonPath('message', 'この見積は受注にできません');
    }

    // TC-107
    public function test_同じ商談のほかの提出済みの見積は失注になる(): void
    {
        [$sales, $deal, $quoteId] = $this->salesWithSubmittedQuote([$this->freeItem()]);
        $otherId = $this->submittedQuote($deal, [$this->freeItem(2)]);
        $draftId = $this->createQuoteVia($deal);

        $this->orderQuote($quoteId);

        $this->assertSame(QuoteStatus::Ordered, Quote::query()->findOrFail($quoteId)->status);
        $this->assertSame(QuoteStatus::Lost, Quote::query()->findOrFail($otherId)->status);
        // 下書きはそのまま
        $this->assertSame(QuoteStatus::Draft, Quote::query()->findOrFail($draftId)->status);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'quote', 'auditable_id' => $otherId, 'action' => AuditAction::StateChanged->value]);
        $this->assertSame($sales->id, Order::query()->firstOrFail()->owner_id);
    }

    // TC-108
    public function test_有効期限を過ぎた見積も受注にできる(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $quoteId = $this->submittedQuote($deal, [$this->freeItem()], ['issue_date' => '2026-01-01', 'valid_until' => '2026-01-31']);

        $this->getJson("/api/quotes/{$quoteId}")->assertJsonPath('data.is_expired', true)->assertJsonPath('data.can.order', true);
        $this->postJson("/api/quotes/{$quoteId}/order")->assertCreated();
    }

    // TC-109
    public function test_受注で在庫が発注点を下回ると管理者と営業全員に通知が作られる(): void
    {
        $admin = $this->createUser(UserRole::Admin, 'admin@example.com');
        $this->createUser(UserRole::Viewer, 'viewer@example.com');
        $product = $this->stockedProduct(stock: 10, reorderPoint: 8);
        [$sales, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);

        $this->orderQuote($quoteId);

        $notifications = AppNotification::query()->where('type', NotificationType::LowStock)->get();
        $this->assertEqualsCanonicalizing([$admin->id, $sales->id], $notifications->pluck('user_id')->all());
        $this->assertSame([$product->id, $product->id], $notifications->pluck('subject_id')->all());
    }

    // TC-209（受注の部分）
    public function test_同じ日の在庫不足の通知が既にあれば受注で増えず受注は成功する(): void
    {
        $product = $this->stockedProduct(stock: 10, reorderPoint: 8);
        [$sales, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);
        app(AppNotificationRepositoryInterface::class)->notify(
            [$sales->id],
            NotificationType::LowStock,
            'product',
            $product->id,
            '既存の通知',
            now()->toImmutable(),
        );

        $this->postJson("/api/quotes/{$quoteId}/order")->assertCreated();

        $this->assertDatabaseCount('app_notifications', 1);
        $this->assertSame(7, $product->refresh()->stock_quantity);
    }

    // TC-110
    public function test_請求前の受注をキャンセルすると在庫が戻り履歴が残る(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [$sales, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);
        $orderId = $this->orderQuote($quoteId);

        $this->postJson("/api/orders/{$orderId}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', OrderStatus::Cancelled->value)
            ->assertJsonPath('data.can.cancel', false);

        $this->assertSame(10, $product->refresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => StockMovementType::OrderCancel->value,
            'quantity_change' => 3,
            'quantity_after' => 10,
            'order_id' => $orderId,
            'user_id' => $sales->id,
        ]);
        $this->assertNotNull(Order::query()->findOrFail($orderId)->cancelled_at);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'order', 'auditable_id' => $orderId, 'action' => AuditAction::StateChanged->value]);
        // 見積・商談の状態は変えない
        $this->assertSame(QuoteStatus::Ordered, Quote::query()->findOrFail($quoteId)->status);
        $this->assertSame(DealStage::Won, Deal::query()->firstOrFail()->stage);
    }

    // TC-111
    public function test_請求済みの受注はキャンセルできない(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);
        $orderId = $this->orderQuote($quoteId);
        $this->setOrderStatus($orderId, OrderStatus::Invoiced);

        $this->postJson("/api/orders/{$orderId}/cancel")
            ->assertStatus(422)
            ->assertJsonPath('message', 'この受注はキャンセルできません');

        $this->assertSame(7, $product->refresh()->stock_quantity);
    }

    // TC-112
    public function test_キャンセル済みの受注はもう一度キャンセルできず在庫は1回だけ戻る(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);
        $orderId = $this->orderQuote($quoteId);
        $this->postJson("/api/orders/{$orderId}/cancel")->assertOk();

        $this->postJson("/api/orders/{$orderId}/cancel")
            ->assertStatus(422)
            ->assertJsonPath('message', 'この受注はキャンセルできません');

        $this->assertSame(10, $product->refresh()->stock_quantity);
        $this->assertSame(1, StockMovement::query()->where('type', StockMovementType::OrderCancel)->count());
    }

    // TC-112a
    public function test_戻すと在庫の上限を超える商品があるとキャンセルできず何も変わらない(): void
    {
        $a = $this->stockedProduct('P-A', '商品A', 5);
        $b = $this->stockedProduct('P-B', '商品B', 5);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($a, 3), $this->productItem($b, 2)]);
        $orderId = $this->orderQuote($quoteId);
        // 受注の後に入庫があり、商品Aの在庫が 999,998 になった
        $a->forceFill(['stock_quantity' => 999_998])->save();
        $movements = StockMovement::query()->count();
        $auditCount = AuditLog::query()->count();

        $this->postJson("/api/orders/{$orderId}/cancel")
            ->assertStatus(422)
            ->assertJsonPath('message', '在庫の上限を超えるためキャンセルできません');

        $this->assertSame(999_998, $a->refresh()->stock_quantity);
        $this->assertSame(3, $b->refresh()->stock_quantity);
        $this->assertSame($movements, StockMovement::query()->count());
        $this->assertSame($auditCount, AuditLog::query()->count());
        $this->assertSame(OrderStatus::Ordered, Order::query()->findOrFail($orderId)->status);
    }

    // R1-014
    public function test_同じ商品が複数行ある受注のキャンセルは合計を1行で戻す(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 2), $this->productItem($product, 1)]);
        $orderId = $this->orderQuote($quoteId);
        $this->assertSame(7, $product->refresh()->stock_quantity);

        $this->postJson("/api/orders/{$orderId}/cancel")->assertOk();

        $this->assertSame(10, $product->refresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', ['order_id' => $orderId, 'type' => StockMovementType::OrderCancel->value, 'quantity_change' => 3, 'quantity_after' => 10]);
    }

    public function test_明細の商品_i_dの大文字小文字が違っても受注のキャンセルは合計を1行で戻す(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 2), $this->productItem($product, 1)]);
        $orderId = $this->orderQuote($quoteId);
        DB::table('order_items')->where('order_id', $orderId)->orderBy('id')->limit(1)->update(['product_id' => strtoupper($product->id)]);

        $this->postJson("/api/orders/{$orderId}/cancel")->assertOk();

        $this->assertSame(10, $product->refresh()->stock_quantity);
        $this->assertSame(1, StockMovement::query()->where('order_id', $orderId)->where('type', StockMovementType::OrderCancel->value)->count());
        $this->assertDatabaseHas('stock_movements', ['order_id' => $orderId, 'type' => StockMovementType::OrderCancel->value, 'quantity_change' => 3, 'quantity_after' => 10]);
    }

    // TC-113
    public function test_受注後に商品・企業・自社情報を変えても受注と見積の表示は変わらない(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [, $deal, $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);
        CompanySetting::query()->findOrFail(CompanySetting::ID)->forceFill(['name' => '自社 旧', 'address' => '旧住所'])->save();
        // 自社情報の変更を反映した状態で改めて受注にする（見積の写しは提出前の値）
        $orderId = $this->orderQuote($quoteId);

        $product->forceFill(['name' => '改名後', 'unit_price' => 9999])->save();
        $deal->company->forceFill(['name' => '変更後の会社', 'address' => '東京都B'])->save();
        CompanySetting::query()->findOrFail(CompanySetting::ID)->forceFill(['name' => '自社 新'])->save();

        $order = $this->getJson("/api/orders/{$orderId}")->assertOk();
        $order->assertJsonPath('data.items.0.name', '商品A')
            ->assertJsonPath('data.items.0.unit_price', 1000)
            ->assertJsonPath('data.customer.name', '株式会社テスト')
            ->assertJsonPath('data.customer.address', '東京都A')
            ->assertJsonPath('data.issuer.name', '自社 旧');
        $this->getJson("/api/quotes/{$quoteId}")->assertOk()
            ->assertJsonPath('data.items.0.name', '商品A')
            ->assertJsonPath('data.items.0.unit_price', 1000)
            ->assertJsonPath('data.customer.address', '東京都A');
    }

    // TC-202
    public function test_受注の相手先と自社情報は受注の作成時の値で見積は提出前のまま(): void
    {
        [, $deal, $quoteId] = $this->salesWithSubmittedQuote([$this->freeItem()]);
        $deal->company->forceFill(['address' => '東京都B'])->save();
        CompanySetting::query()->findOrFail(CompanySetting::ID)->forceFill(['name' => '変更後の自社'])->save();

        $orderId = $this->orderQuote($quoteId);

        $this->getJson("/api/orders/{$orderId}")
            ->assertJsonPath('data.customer.address', '東京都B')
            ->assertJsonPath('data.issuer.name', '変更後の自社');
        $this->getJson("/api/quotes/{$quoteId}")
            ->assertJsonPath('data.customer.address', '東京都A')
            ->assertJsonPath('data.issuer.name', '（未設定）');
    }

    // TC-114・R1-006（担当外 403、状態不適合 422）
    public function test_担当外の営業はキャンセルできない(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);
        $orderId = $this->orderQuote($quoteId);
        $other = $this->createUser(UserRole::Sales, 'other@example.com');
        $this->actingAs($other);

        $this->getJson("/api/orders/{$orderId}")->assertOk()->assertJsonPath('data.can.cancel', false);
        $this->postJson("/api/orders/{$orderId}/cancel")->assertForbidden();

        $this->assertSame(OrderStatus::Ordered, Order::query()->findOrFail($orderId)->status);
        $this->assertSame(7, $product->refresh()->stock_quantity);

        // 管理者は担当でなくてもキャンセルできる
        $this->actingAs($this->createUser(UserRole::Admin, 'admin@example.com'));
        $this->postJson("/api/orders/{$orderId}/cancel")->assertOk();
    }

    public function test_担当外の営業は受注にできない(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [, , $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);
        $this->actingAs($this->createUser(UserRole::Sales, 'other@example.com'));

        $this->getJson("/api/quotes/{$quoteId}")->assertJsonPath('data.can.order', false);
        $this->postJson("/api/quotes/{$quoteId}/order")->assertForbidden();

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $product->refresh()->stock_quantity);
    }

    // TC-114a（請求の部分は #13 で確認する）
    public function test_商談の担当が変わっても見積の担当営業が受注にでき受注の担当は引き継がれる(): void
    {
        [$salesA, $deal, $quoteId] = $this->salesWithSubmittedQuote([$this->freeItem()]);
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $deal->forceFill(['owner_id' => $salesB->id])->save();

        $this->postJson("/api/quotes/{$quoteId}/order")
            ->assertCreated()
            ->assertJsonPath('data.owner.id', $salesA->id);
    }

    // TC-023a（受注・キャンセルの部分）
    public function test_閲覧のみは受注にもキャンセルにもできない(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [$sales, , $submittedQuoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 3)]);
        $otherDeal = $this->createDeal($this->createCompany($sales, ['name' => '別の会社']), $sales, ['name' => '別の商談']);
        $orderId = $this->orderQuote($this->submittedQuote($otherDeal, [$this->productItem($product, 1)]));
        $this->actingAs($this->viewer());

        $this->postJson("/api/quotes/{$submittedQuoteId}/order")->assertForbidden();
        $this->postJson("/api/orders/{$orderId}/cancel")->assertForbidden();
        $this->getJson("/api/orders/{$orderId}")->assertOk()->assertJsonPath('data.can.cancel', false);

        $this->assertSame(QuoteStatus::Submitted, Quote::query()->findOrFail($submittedQuoteId)->status);
        $this->assertSame(OrderStatus::Ordered, Order::query()->findOrFail($orderId)->status);
        $this->assertSame(9, $product->refresh()->stock_quantity);
    }

    public function test_存在しない見積や受注は404(): void
    {
        $this->actingAs($this->createUser(UserRole::Admin));

        $this->postJson('/api/quotes/01JZZZZZZZZZZZZZZZZZZZZZZZ/order')->assertNotFound();
        $this->postJson('/api/orders/01JZZZZZZZZZZZZZZZZZZZZZZZ/cancel')->assertNotFound();
        $this->getJson('/api/orders/01JZZZZZZZZZZZZZZZZZZZZZZZ')->assertNotFound();
    }

    public function test_受注の一覧は絞り込みと並び替えができ詳細から関連へ移れる(): void
    {
        $product = $this->stockedProduct(stock: 100);
        [$sales, $deal, $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 1)]);
        $first = $this->orderQuote($quoteId);
        $secondDeal = $this->createDeal($this->createCompany($sales, ['name' => '別の会社']), $sales, ['name' => '商談2']);
        $second = $this->orderQuote($this->submittedQuote($secondDeal, [$this->productItem($product, 2, 5000)]));
        $this->postJson("/api/orders/{$second}/cancel")->assertOk();

        $this->getJson('/api/orders')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/orders?q=別の')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $second);
        $this->getJson('/api/orders?status='.OrderStatus::Cancelled->value)->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $second);
        $this->getJson("/api/orders?company_id={$deal->company_id}")->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $first);
        $this->getJson('/api/orders?ordered_from='.now()->addDay()->toDateString())->assertJsonCount(0, 'data');
        $this->getJson('/api/orders?ordered_from=2026-12-31&ordered_to=2026-01-01')->assertStatus(422);
        $this->getJson('/api/orders?sort=-total')->assertJsonPath('data.0.id', $second);
        $this->getJson("/api/companies/{$deal->company_id}/orders")->assertJsonCount(1, 'data');
        $this->getJson("/api/companies/{$deal->company_id}")->assertJsonPath('data.counts.orders', 1);

        $this->getJson("/api/orders/{$first}")
            ->assertJsonPath('data.quote.id', $quoteId)
            ->assertJsonPath('data.deal.id', $deal->id)
            ->assertJsonPath('data.company.id', $deal->company_id);
        $this->getJson("/api/quotes/{$quoteId}")
            ->assertJsonPath('data.order.id', $first)
            ->assertJsonPath('data.can.order', false);
    }

    public function test_受注のある商談・商品・企業の参照の件数に受注が数えられる(): void
    {
        $product = $this->stockedProduct(stock: 10);
        [, $deal, $quoteId] = $this->salesWithSubmittedQuote([$this->productItem($product, 1)]);
        $this->orderQuote($quoteId);

        $this->assertSame(1, app(DealRepositoryInterface::class)->referenceCounts($deal)['orders']);
        $this->assertSame(1, app(ProductRepositoryInterface::class)->referenceCounts($product)['order_items']);
        $this->assertSame(1, app(CompanyRepositoryInterface::class)->referenceCounts(Company::query()->findOrFail($deal->company_id))['orders']);
    }
}
