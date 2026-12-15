<?php

namespace Tests\Feature\Order;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Deal;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Tests\Feature\Quote\QuoteTestCase;

/**
 * 受注のテストの共通処理（在庫つきの商品と、提出済みの見積を作る）。
 */
abstract class OrderTestCase extends QuoteTestCase
{
    /**
     * 在庫つきの商品を作る。
     */
    protected function stockedProduct(string $code = 'P-001', string $name = '商品A', int $stock = 10, int $reorderPoint = 0): Product
    {
        $product = new Product(['code' => $code, 'name' => $name, 'unit_price' => 1000, 'reorder_point' => $reorderPoint]);
        $product->forceFill(['stock_quantity' => $stock])->save();

        return $product->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    protected function productItem(Product $product, int $quantity, int $unitPrice = 1000): array
    {
        return ['product_id' => $product->id, 'quantity' => $quantity, 'unit_price' => $unitPrice];
    }

    /**
     * 見積を作って提出し、その ID を返す（操作は今ログインしているユーザー）。
     *
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $attributes
     */
    protected function submittedQuote(Deal $deal, array $items, array $attributes = []): string
    {
        $id = (string) $this->postJson('/api/quotes', $this->quotePayload($deal, $items, $attributes))
            ->assertCreated()
            ->json('data.id');
        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])->assertOk();

        return $id;
    }

    /**
     * 営業が担当の商談の見積を提出し、ログイン状態のまま ID を返す。
     *
     * @param  list<array<string, mixed>>  $items
     * @return array{User, Deal, string}
     */
    protected function salesWithSubmittedQuote(array $items): array
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);

        return [$sales, $deal, $this->submittedQuote($deal, $items)];
    }

    /**
     * 受注にして、受注の ID を返す。
     */
    protected function orderQuote(string $quoteId): string
    {
        return (string) $this->postJson("/api/quotes/{$quoteId}/order")->assertCreated()->json('data.id');
    }

    protected function viewer(): User
    {
        return $this->createUser(UserRole::Viewer, 'viewer@example.com');
    }

    protected function setOrderStatus(string $orderId, OrderStatus $status): void
    {
        Order::query()->findOrFail($orderId)->forceFill(['status' => $status])->save();
    }
}
