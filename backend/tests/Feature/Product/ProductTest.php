<?php

namespace Tests\Feature\Product;

use App\Enums\NotificationType;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Tests\Feature\Auth\AuthTestCase;

class ProductTest extends AuthTestCase
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createProduct(array $attributes = [], int $stock = 0): Product
    {
        $product = new Product([
            'code' => 'P-001',
            'name' => '商品A',
            'unit_price' => 1000,
            'reorder_point' => 0,
            ...$attributes,
        ]);
        $product->forceFill(['stock_quantity' => $stock])->save();

        return $product->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $code = 'P-100'): array
    {
        return ['code' => $code, 'name' => '新商品', 'unit_price' => 500, 'reorder_point' => 3, 'memo' => 'メモ'];
    }

    // TC-064
    public function test_管理者が商品を作成すると在庫数は0になる(): void
    {
        $this->actingAs($this->createUser(UserRole::Admin));

        $this->postJson('/api/products', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.stock_quantity', 0)
            ->assertJsonPath('data.lock_version', 0)
            ->assertJsonPath('data.is_low_stock', true)
            ->assertJsonPath('data.can.update', true)
            ->assertJsonPath('data.can.stockIn', true);

        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'product', 'action' => 1]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_作成時に在庫数を指定しても無視される(): void
    {
        $this->actingAs($this->createUser(UserRole::Admin));

        $this->postJson('/api/products', [...$this->payload(), 'stock_quantity' => 50])
            ->assertCreated()
            ->assertJsonPath('data.stock_quantity', 0);
    }

    public function test_項目の形式と範囲を検証する(): void
    {
        $this->actingAs($this->createUser(UserRole::Admin));

        $this->postJson('/api/products', [])->assertJsonValidationErrors(['code', 'name', 'unit_price', 'reorder_point']);
        $this->postJson('/api/products', [...$this->payload(), 'code' => str_repeat('a', 51)])->assertJsonValidationErrors('code');
        $this->postJson('/api/products', [...$this->payload(), 'name' => str_repeat('あ', 101)])->assertJsonValidationErrors('name');
        $this->postJson('/api/products', [...$this->payload(), 'unit_price' => -1])->assertJsonValidationErrors('unit_price');
        $this->postJson('/api/products', [...$this->payload(), 'unit_price' => 100000000])->assertJsonValidationErrors('unit_price');
        $this->postJson('/api/products', [...$this->payload(), 'reorder_point' => 1000000])->assertJsonValidationErrors('reorder_point');
        $this->postJson('/api/products', [...$this->payload('P-MAX'), 'unit_price' => 99999999, 'reorder_point' => 999999])->assertCreated();
    }

    // TC-065
    public function test_既存と同じ商品コードでは作成も更新もできない(): void
    {
        $this->actingAs($this->createUser(UserRole::Admin));
        $this->createProduct(['code' => 'P-DUP']);
        $other = $this->createProduct(['code' => 'P-OTHER']);

        $this->postJson('/api/products', $this->payload('P-DUP'))->assertStatus(422)->assertJsonValidationErrors('code');
        $this->putJson("/api/products/{$other->id}", [...$this->payload('P-DUP'), 'lock_version' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors('code');
        // 自分自身のコードのままなら更新できる
        $this->putJson("/api/products/{$other->id}", [...$this->payload('P-OTHER'), 'lock_version' => 0])->assertOk();
    }

    // TC-066
    public function test_営業と閲覧のみは商品を作成も更新もアーカイブも削除もできない(): void
    {
        $product = $this->createProduct();

        foreach ([UserRole::Sales, UserRole::Viewer] as $i => $role) {
            $this->actingAs($this->createUser($role, "u{$i}@example.com"));

            $this->postJson('/api/products', $this->payload())->assertForbidden();
            $this->putJson("/api/products/{$product->id}", [...$this->payload(), 'lock_version' => 0])->assertForbidden();
            $this->postJson("/api/products/{$product->id}/archive")->assertForbidden();
            $this->deleteJson("/api/products/{$product->id}")->assertForbidden();
            $this->getJson("/api/products/{$product->id}")
                ->assertOk()
                ->assertJsonPath('data.can.update', false)
                ->assertJsonPath('data.can.delete', false);
        }

        $this->assertDatabaseCount('products', 1);
        $this->assertSame(0, $product->refresh()->lock_version);
    }

    // TC-067
    public function test_営業が5入庫すると在庫が増えて履歴に1行残る(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $product = $this->createProduct(stock: 10);
        $this->actingAs($sales);

        $this->postJson("/api/products/{$product->id}/stock-in", ['quantity' => 5, 'note' => '納品'])
            ->assertOk()
            ->assertJsonPath('data.stock_quantity', 15)
            ->assertJsonPath('data.lock_version', 0);

        $movement = StockMovement::query()->sole();
        $this->assertSame(StockMovementType::StockIn, $movement->type);
        $this->assertSame(5, $movement->quantity_change);
        $this->assertSame(15, $movement->quantity_after);
        $this->assertSame($sales->id, $movement->user_id);
        $this->assertSame('納品', $movement->note);

        $this->getJson("/api/products/{$product->id}/stock-movements")
            ->assertOk()
            ->assertJsonPath('data.0.type', StockMovementType::StockIn->value)
            ->assertJsonPath('data.0.quantity_change', 5)
            ->assertJsonPath('data.0.quantity_after', 15)
            ->assertJsonPath('data.0.user.id', $sales->id);
        // 在庫の操作は操作履歴に残さない（stock_movements が正本）
        $this->assertDatabaseCount('audit_logs', 0);
    }

    // TC-068
    public function test_入庫数は1から999999まで(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));
        $product = $this->createProduct(stock: 10);
        $url = "/api/products/{$product->id}/stock-in";

        $this->postJson($url, ['quantity' => 0])->assertStatus(422)->assertJsonValidationErrors('quantity');
        $this->postJson($url, ['quantity' => -1])->assertStatus(422)->assertJsonValidationErrors('quantity');
        $this->postJson($url, ['quantity' => 1000000])->assertStatus(422)->assertJsonValidationErrors('quantity');
        $this->postJson($url, ['quantity' => 1, 'note' => str_repeat('あ', 256)])->assertStatus(422)->assertJsonValidationErrors('note');

        $this->assertSame(10, $product->refresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    // TC-069
    public function test_棚卸しで8にすると在庫が8になり差が履歴に残る(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));
        $product = $this->createProduct(stock: 10);

        $this->postJson("/api/products/{$product->id}/stocktake", ['quantity' => 8, 'note' => '破損'])
            ->assertOk()
            ->assertJsonPath('data.stock_quantity', 8);

        $movement = StockMovement::query()->sole();
        $this->assertSame(StockMovementType::Stocktake, $movement->type);
        $this->assertSame(-2, $movement->quantity_change);
        $this->assertSame(8, $movement->quantity_after);
    }

    // TC-070
    public function test_棚卸しは0まで下げられ負の数は422(): void
    {
        $this->actingAs($this->createUser(UserRole::Admin));
        $product = $this->createProduct(stock: 10);
        $url = "/api/products/{$product->id}/stocktake";

        $this->postJson($url, ['quantity' => -1])->assertStatus(422)->assertJsonValidationErrors('quantity');
        $this->postJson($url, ['quantity' => 1000000])->assertStatus(422)->assertJsonValidationErrors('quantity');
        $this->postJson($url, ['quantity' => 0])->assertOk()->assertJsonPath('data.stock_quantity', 0);

        $this->assertSame(-10, StockMovement::query()->sole()->quantity_change);
    }

    // TC-071
    public function test_棚卸しで数が変わらなければ履歴は増えない(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));
        $product = $this->createProduct(['reorder_point' => 20], stock: 10);

        $this->postJson("/api/products/{$product->id}/stocktake", ['quantity' => 10])
            ->assertOk()
            ->assertJsonPath('data.stock_quantity', 10);

        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('app_notifications', 0);
    }

    // TC-072
    public function test_商品を更新しても在庫数は変わらない(): void
    {
        $this->actingAs($this->createUser(UserRole::Admin));
        $product = $this->createProduct(stock: 10);

        $this->putJson("/api/products/{$product->id}", [
            ...$this->payload('P-001'), 'unit_price' => 2000, 'stock_quantity' => 999, 'lock_version' => 0,
        ])
            ->assertOk()
            ->assertJsonPath('data.unit_price', 2000)
            ->assertJsonPath('data.stock_quantity', 10)
            ->assertJsonPath('data.lock_version', 1);

        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'product', 'action' => 2]);
        $this->assertDatabaseMissing('audit_logs', ['after' => json_encode(['stock_quantity' => 999])]);
    }

    public function test_在庫の操作では商品の版は変わらず編集の版とも競合しない(): void
    {
        $this->actingAs($this->createUser(UserRole::Admin));
        $product = $this->createProduct(stock: 10);

        $this->postJson("/api/products/{$product->id}/stock-in", ['quantity' => 5])->assertOk();
        $this->postJson("/api/products/{$product->id}/stocktake", ['quantity' => 3])->assertOk();

        $this->assertSame(0, $product->refresh()->lock_version);
        $this->putJson("/api/products/{$product->id}", [...$this->payload('P-001'), 'lock_version' => 0])->assertOk();
    }

    public function test_古い版で更新すると409_アーカイブ済みへの再アーカイブは422_権限なしは403(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $this->actingAs($admin);
        $product = $this->createProduct();

        $this->putJson("/api/products/{$product->id}", [...$this->payload('P-001'), 'lock_version' => 0])->assertOk();
        $this->putJson("/api/products/{$product->id}", [...$this->payload('P-001'), 'lock_version' => 0])->assertStatus(409);

        $this->postJson("/api/products/{$product->id}/archive")->assertOk()->assertJsonPath('data.can.unarchive', true);
        $this->postJson("/api/products/{$product->id}/archive")->assertStatus(422);
        $this->postJson("/api/products/{$product->id}/unarchive")->assertOk()->assertJsonPath('data.archived_at', null);
        $this->postJson("/api/products/{$product->id}/unarchive")->assertStatus(422);

        // 判定の順は 403 → 409
        $this->actingAs($this->createUser(UserRole::Sales, 'sales@example.com'));
        $this->putJson("/api/products/{$product->id}", [...$this->payload('P-001'), 'lock_version' => 0])->assertForbidden();
    }

    // TC-073
    public function test_一覧に在庫不足の印が付き在庫不足だけに絞り込める(): void
    {
        $this->actingAs($this->createUser(UserRole::Viewer));
        $low = $this->createProduct(['code' => 'P-LOW', 'reorder_point' => 5], stock: 3);
        $this->createProduct(['code' => 'P-OK', 'reorder_point' => 5], stock: 8);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.code', 'P-LOW')
            ->assertJsonPath('data.0.is_low_stock', true)
            ->assertJsonPath('data.1.is_low_stock', false);

        $this->getJson('/api/products?low_stock=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $low->id);
    }

    // TC-075
    public function test_在庫が発注点と同じなら在庫不足ではない(): void
    {
        $this->actingAs($this->createUser(UserRole::Viewer));
        $this->createProduct(['reorder_point' => 5], stock: 5);

        $this->getJson('/api/products')->assertOk()->assertJsonPath('data.0.is_low_stock', false);
        $this->getJson('/api/products?low_stock=1')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_一覧は検索と並び替えができアーカイブ済みは既定で除かれる(): void
    {
        $this->actingAs($this->createUser(UserRole::Viewer));
        $this->createProduct(['code' => 'A-1', 'name' => 'りんご'], stock: 5);
        $this->createProduct(['code' => 'B-2', 'name' => 'みかん'], stock: 9);
        $this->createProduct(['code' => 'C-3', 'name' => 'ぶどう', 'archived_at' => now()], stock: 1);

        $this->getJson('/api/products')->assertJsonCount(2, 'data');
        $this->getJson('/api/products?include_archived=1')->assertJsonCount(3, 'data');
        $this->getJson('/api/products?q=みかん')->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'B-2');
        $this->getJson('/api/products?q=A-')->assertJsonCount(1, 'data');
        $this->getJson('/api/products?sort=-stock_quantity')->assertJsonPath('data.0.code', 'B-2');
        $this->getJson('/api/products?sort=password')->assertOk();
    }

    // TC-076（見積明細の参照は QuoteTest、受注明細の参照は #12 で確認する）。ここでは増減履歴の参照を確認する
    public function test_増減履歴がある商品は削除できず_ない商品は削除できる(): void
    {
        $this->actingAs($this->createUser(UserRole::Admin));
        $used = $this->createProduct(['code' => 'P-USED']);
        $unused = $this->createProduct(['code' => 'P-UNUSED']);
        $this->postJson("/api/products/{$used->id}/stock-in", ['quantity' => 1])->assertOk();

        $this->deleteJson("/api/products/{$used->id}")->assertStatus(422);
        $this->assertDatabaseHas('products', ['id' => $used->id]);

        $this->deleteJson("/api/products/{$unused->id}")->assertNoContent();
        $this->assertDatabaseMissing('products', ['id' => $unused->id]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'product', 'action' => 3, 'auditable_id' => $unused->id]);
    }

    // TC-023a（入庫の部分）
    public function test_閲覧のみは入庫も棚卸しもできず在庫は変わらない(): void
    {
        $this->actingAs($this->createUser(UserRole::Viewer));
        $product = $this->createProduct(stock: 10);

        $this->postJson("/api/products/{$product->id}/stock-in", ['quantity' => 5])->assertForbidden();
        $this->postJson("/api/products/{$product->id}/stocktake", ['quantity' => 5])->assertForbidden();
        $this->getJson("/api/products/{$product->id}")
            ->assertJsonPath('data.can.stockIn', false)
            ->assertJsonPath('data.can.stocktake', false);

        $this->assertSame(10, $product->refresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    // TC-197
    public function test_在庫は999999を超えられない(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));
        $product = $this->createProduct(stock: 999_990);
        $url = "/api/products/{$product->id}/stock-in";

        $this->postJson($url, ['quantity' => 10])->assertStatus(422)->assertJsonValidationErrors('quantity');
        $this->assertSame(999_990, $product->refresh()->stock_quantity);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->postJson($url, ['quantity' => 9])->assertOk()->assertJsonPath('data.stock_quantity', 999_999);
    }

    // TC-210
    public function test_棚卸しで発注点を下回ると管理者と営業全員に通知が作られる(): void
    {
        $admin = $this->createUser(UserRole::Admin, 'admin@example.com');
        $sales = $this->createUser(UserRole::Sales, 'sales@example.com');
        $viewer = $this->createUser(UserRole::Viewer, 'viewer@example.com');
        $inactive = $this->createUser(UserRole::Sales, 'inactive@example.com', isActive: false);
        $product = $this->createProduct(['reorder_point' => 5], stock: 10);
        $this->actingAs($sales);

        $this->postJson("/api/products/{$product->id}/stocktake", ['quantity' => 3])->assertOk();

        $this->assertEqualsCanonicalizing(
            [$admin->id, $sales->id],
            AppNotification::query()->where('type', NotificationType::LowStock)->pluck('user_id')->all(),
        );
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $viewer->id]);
        $this->assertDatabaseMissing('app_notifications', ['user_id' => $inactive->id]);
        $this->assertDatabaseHas('app_notifications', ['subject_type' => 'product', 'subject_id' => $product->id]);
    }

    public function test_すでに発注点を下回っている商品の棚卸しでは通知を作らない(): void
    {
        $this->actingAs($this->createUser(UserRole::Admin));
        $product = $this->createProduct(['reorder_point' => 5], stock: 3);

        $this->postJson("/api/products/{$product->id}/stocktake", ['quantity' => 1])->assertOk();
        $this->postJson("/api/products/{$product->id}/stock-in", ['quantity' => 1])->assertOk();

        $this->assertDatabaseCount('app_notifications', 0);
    }

    // TC-209（受注の部分は Order/OrderTest で確認する）。同じ日に再び下回っても通知は増えない
    public function test_同じ日に再び発注点を下回っても通知は増えない(): void
    {
        $this->actingAs($this->createUser(UserRole::Admin));
        $product = $this->createProduct(['reorder_point' => 5], stock: 10);
        $url = "/api/products/{$product->id}/stocktake";

        $this->postJson($url, ['quantity' => 3])->assertOk();
        $this->assertDatabaseCount('app_notifications', 1);

        $this->postJson($url, ['quantity' => 10])->assertOk();
        $this->postJson($url, ['quantity' => 3])->assertOk();

        $this->assertDatabaseCount('app_notifications', 1);
    }

    // TC-168（在庫不足の部分）
    public function test_毎日の通知処理で発注点を下回る商品の通知が管理者と営業に作られる(): void
    {
        $admin1 = $this->createUser(UserRole::Admin, 'admin1@example.com');
        $admin2 = $this->createUser(UserRole::Admin, 'admin2@example.com');
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $this->createUser(UserRole::Viewer, 'viewer@example.com');
        $this->createUser(UserRole::Sales, 'c@example.com', isActive: false);
        $low = $this->createProduct(['code' => 'P-LOW', 'reorder_point' => 5], stock: 2);
        $this->createProduct(['code' => 'P-OK', 'reorder_point' => 5], stock: 5);
        $archived = $this->createProduct(['code' => 'P-ARCHIVED', 'reorder_point' => 5, 'archived_at' => now()], stock: 0);

        $this->artisan('app:daily-notifications')->assertSuccessful();

        $notifications = AppNotification::query()->where('type', NotificationType::LowStock)->get();
        // アーカイブ済みの商品も、発注点を下回っていれば対象（ADR 11）
        $this->assertCount(8, $notifications);
        $this->assertEqualsCanonicalizing(
            [$admin1->id, $admin2->id, $salesA->id, $salesB->id],
            $notifications->pluck('user_id')->unique()->values()->all(),
        );
        $this->assertEqualsCanonicalizing([$low->id, $archived->id], $notifications->pluck('subject_id')->unique()->values()->all());

        // 同じ日にもう一度実行しても増えず、既読も変わらない
        $notifications->first()->update(['read_at' => now()]);
        $this->artisan('app:daily-notifications')->assertSuccessful();
        $this->assertDatabaseCount('app_notifications', 8);
        $this->assertSame(1, AppNotification::query()->whereNotNull('read_at')->count());
    }

    public function test_増減履歴は新しい順で20件ずつ返す(): void
    {
        $this->actingAs($this->createUser(UserRole::Viewer));
        $user = User::query()->firstOrFail();
        $product = $this->createProduct();
        foreach (range(1, 21) as $i) {
            StockMovement::query()->create([
                'product_id' => $product->id,
                'type' => StockMovementType::StockIn,
                'quantity_change' => 1,
                'quantity_after' => $i,
                'user_id' => $user->id,
                'created_at' => now()->addSeconds($i),
            ]);
        }

        $this->getJson("/api/products/{$product->id}/stock-movements")
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('data.0.quantity_after', 21)
            ->assertJsonPath('meta.total', 21);
    }
}
