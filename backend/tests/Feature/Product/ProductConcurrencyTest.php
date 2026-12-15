<?php

namespace Tests\Feature\Product;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Tests\Feature\ConcurrentTestCase;

class ProductConcurrencyTest extends ConcurrentTestCase
{
    // TC-196（入庫と棚卸しの同時実行。入庫と受注は Order/OrderConcurrencyTest で確認する）
    public function test_入庫と棚卸しを同時に行っても在庫と履歴が食い違わない(): void
    {
        $sales = User::factory()->create(['email' => 'sales@example.com', 'role' => UserRole::Sales]);
        $admin = User::factory()->create(['email' => 'admin@example.com', 'role' => UserRole::Admin]);
        $product = new Product(['code' => 'P-001', 'name' => '商品A', 'unit_price' => 1000, 'reorder_point' => 0]);
        $product->forceFill(['stock_quantity' => 10])->save();

        $responses = $this->callConcurrently([
            ['method' => 'POST', 'uri' => "/api/products/{$product->id}/stock-in", 'actor' => $sales->id, 'body' => ['quantity' => 5]],
            ['method' => 'POST', 'uri' => "/api/products/{$product->id}/stocktake", 'actor' => $admin->id, 'body' => ['quantity' => 20]],
        ], ['stock.before-product-lock']);

        $this->assertSame([200, 200], array_column($responses, 'status'));

        // どちらが先でも、履歴をたどると最終の在庫になり、各行は直前の行の増減後の在庫と増減数が合う
        $movements = StockMovement::query()->orderBy('id')->get();
        $this->assertCount(2, $movements);
        $quantity = 10;
        foreach ($movements as $movement) {
            $quantity += $movement->quantity_change;
            $this->assertSame($quantity, $movement->quantity_after);
        }
        $this->assertSame($quantity, $product->refresh()->stock_quantity);
        $this->assertContains($quantity, [20, 25]);
    }
}
