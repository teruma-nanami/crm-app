<?php

namespace Tests\Feature\Quote;

use App\Enums\DealStage;
use App\Enums\QuoteStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Quote;
use App\UseCases\Quote\CreateQuoteAction;
use Illuminate\Support\Carbon;

class QuoteTest extends QuoteTestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // TC-077・TC-203
    public function test_商品の行と自由入力の行で見積を作成できる(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $product = $this->createProduct();
        $this->actingAs($sales);

        $response = $this->postJson('/api/quotes', $this->quotePayload($deal, [
            ['product_id' => $product->id, 'quantity' => 3, 'unit_price' => 1000],
            $this->freeItem(1, 5000),
        ]))
            ->assertCreated()
            ->assertJsonPath('data.status', QuoteStatus::Draft->value)
            ->assertJsonPath('data.number', 'Q-'.now()->year.'-0001')
            ->assertJsonPath('data.version', 1)
            ->assertJsonPath('data.subtotal', 8000)
            ->assertJsonPath('data.tax_amount', 800)
            ->assertJsonPath('data.total', 8800)
            ->assertJsonPath('data.owner.id', $sales->id)
            ->assertJsonPath('data.company.id', $deal->company_id)
            ->assertJsonPath('data.valid_until', '2027-01-14')
            ->assertJsonPath('data.items.0.name', '商品A')
            ->assertJsonPath('data.items.0.product_code', 'P-001')
            ->assertJsonPath('data.items.0.amount', 3000)
            ->assertJsonPath('data.items.1.product_id', null)
            ->assertJsonPath('data.items.1.amount', 5000)
            ->assertJsonPath('data.can.update', true)
            ->assertJsonPath('data.can.submit', true)
            ->assertJsonPath('data.can.revise', false);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'quote', 'auditable_id' => $response->json('data.id'), 'action' => 1]);
    }

    // TC-078
    public function test_消費税は10パーセントで1円未満を切り捨てる(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);

        $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem(1, 1005)]))
            ->assertCreated()
            ->assertJsonPath('data.subtotal', 1005)
            ->assertJsonPath('data.tax_amount', 100)
            ->assertJsonPath('data.total', 1105);
    }

    // TC-079
    public function test_商品の行で単価を変えて保存でき品名は商品名になる(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $product = $this->createProduct();
        $this->actingAs($sales);

        $this->postJson('/api/quotes', $this->quotePayload($deal, [
            ['product_id' => $product->id, 'name' => '無視される名前', 'quantity' => 2, 'unit_price' => 900],
        ]))
            ->assertCreated()
            ->assertJsonPath('data.items.0.unit_price', 900)
            ->assertJsonPath('data.items.0.name', '商品A')
            ->assertJsonPath('data.subtotal', 1800);
    }

    // TC-080・TC-081
    public function test_明細は1行から50行まで(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);

        $this->postJson('/api/quotes', $this->quotePayload($deal, []))->assertStatus(422)->assertJsonValidationErrors('items');
        $this->postJson('/api/quotes', $this->quotePayload($deal, array_fill(0, 50, $this->freeItem())))->assertCreated();
        $this->postJson('/api/quotes', $this->quotePayload($deal, array_fill(0, 51, $this->freeItem())))
            ->assertStatus(422)
            ->assertJsonValidationErrors('items');
    }

    // TC-082
    public function test_数量は1から9999まで(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);

        foreach ([0, 10000] as $quantity) {
            $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem($quantity)]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('items.0.quantity');
        }
        foreach ([1, 9999] as $quantity) {
            $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem($quantity)]))->assertCreated();
        }
    }

    // TC-083・TC-083a
    public function test_自由入力の行は品名が必須で単価は0以上(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);

        $this->postJson('/api/quotes', $this->quotePayload($deal, [['quantity' => 1, 'unit_price' => 100]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('items.0.name');
        $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem(1, -1)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('items.0.unit_price');
    }

    // TC-198
    public function test_単価は0から99999999まで(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);

        $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem(1, 99999999)]))->assertCreated();
        $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem(1, 100000000)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('items.0.unit_price');
    }

    // TC-199
    public function test_上限の組み合わせでも金額が整数で返る(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);

        $this->postJson('/api/quotes', $this->quotePayload($deal, array_fill(0, 50, $this->freeItem(9999, 99999999))))
            ->assertCreated()
            ->assertJsonPath('data.items.0.amount', 999899990001)
            ->assertJsonPath('data.subtotal', 49994999500050)
            ->assertJsonPath('data.tax_amount', 4999499950005)
            ->assertJsonPath('data.total', 54994499450055);
    }

    // TC-084・TC-206
    public function test_アーカイブした商品は明細に使えない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $archived = $this->createProduct(['code' => 'OLD', 'archived_at' => now()]);
        $this->actingAs($sales);

        $this->postJson('/api/quotes', $this->quotePayload($deal, [
            ['product_id' => $archived->id, 'quantity' => 1, 'unit_price' => 100],
        ]))->assertStatus(422)->assertJsonValidationErrors('items.0.product_id');
        $this->assertDatabaseCount('quotes', 0);

        $id = $this->createQuoteVia($deal);
        $this->putJson("/api/quotes/{$id}", [
            ...$this->quotePayload($deal, [['product_id' => $archived->id, 'quantity' => 1, 'unit_price' => 100]]),
            'lock_version' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors('items.0.product_id');
        $this->assertSame(0, Quote::query()->findOrFail($id)->lock_version);
    }

    public function test_既存の行の商品があとからアーカイブされても保存でき_新しい行は422(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $product = $this->createProduct();
        $this->actingAs($sales);
        $created = $this->postJson('/api/quotes', $this->quotePayload($deal, [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 1000],
        ]))->assertCreated();
        $id = $created->json('data.id');
        $itemId = $created->json('data.items.0.id');
        $product->forceFill(['archived_at' => now()])->save();

        $updated = $this->putJson("/api/quotes/{$id}", [
            ...$this->quotePayload($deal, [['id' => $itemId, 'product_id' => $product->id, 'quantity' => 2, 'unit_price' => 800]]),
            'lock_version' => 0,
        ]);
        $updated->assertOk()->assertJsonPath('data.items.0.unit_price', 800)->assertJsonPath('data.items.0.name', '商品A');
        $itemId = $updated->json('data.items.0.id');

        $this->putJson("/api/quotes/{$id}", [
            ...$this->quotePayload($deal, [
                ['id' => $itemId, 'product_id' => $product->id, 'quantity' => 2, 'unit_price' => 800],
                ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 100],
            ]),
            'lock_version' => 1,
        ])->assertStatus(422)->assertJsonValidationErrors('items.1.product_id');
    }

    public function test_状態に旧版を指定すると旧版を含む指定がなくても旧版が出る(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal);
        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])->assertOk();
        $this->postJson("/api/quotes/{$id}/revise")->assertCreated();

        $this->getJson('/api/quotes?status=5')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
    }

    // TC-085・TC-195
    public function test_受注と失注とアーカイブの商談には見積を作れない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);

        foreach ([DealStage::Won, DealStage::Lost] as $stage) {
            $deal->forceFill(['stage' => $stage])->save();
            $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem()]))
                ->assertStatus(422)
                ->assertJsonPath('message', 'この商談は終了しています');
        }

        $deal->forceFill(['stage' => DealStage::Proposal, 'archived_at' => now()])->save();
        $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem()]))->assertStatus(422);
        $this->assertDatabaseCount('quotes', 0);
        $this->getJson("/api/deals/{$deal->id}")->assertJsonPath('data.can.createQuote', false);
    }

    public function test_アーカイブした企業の商談には見積を作れない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $deal->company->forceFill(['archived_at' => now()])->save();
        $this->actingAs($sales);

        $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem()]))->assertStatus(422);
        $this->assertDatabaseCount('quotes', 0);
    }

    // TC-086
    public function test_クライアントが送った金額は使われない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);

        $this->postJson('/api/quotes', [
            ...$this->quotePayload($deal, [[...$this->freeItem(2, 500), 'amount' => 1]]),
            'subtotal' => 1,
            'tax_amount' => 1,
            'total' => 1,
        ])
            ->assertCreated()
            ->assertJsonPath('data.items.0.amount', 1000)
            ->assertJsonPath('data.subtotal', 1000)
            ->assertJsonPath('data.tax_amount', 100)
            ->assertJsonPath('data.total', 1100);
    }

    // R1-004
    public function test_明細だけを変えた更新も操作履歴に明細が残る(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $created = $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem(1, 1000)]))->assertCreated();
        $id = $created->json('data.id');

        $this->putJson("/api/quotes/{$id}", [...$this->quotePayload($deal, [$this->freeItem(1, 1000, '作業費B')]), 'lock_version' => 0])->assertOk();

        $log = AuditLog::query()->where('auditable_id', $id)->where('action', 2)->firstOrFail();
        $this->assertSame('作業費', $log->before['items'][0]['name']);
        $this->assertSame('作業費B', $log->after['items'][0]['name']);
        $this->assertArrayNotHasKey('id', $log->after['items'][0]);
    }

    // R1-003（API 側）
    public function test_単価が未入力なら422になる(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);

        $this->postJson('/api/quotes', $this->quotePayload($deal, [['name' => '作業費', 'quantity' => 1]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('items.0.unit_price');
    }

    // TC-087・TC-203
    public function test_下書きは上書きで更新でき番号と写しは変わらない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $product = $this->createProduct();
        $this->actingAs($sales);
        $created = $this->postJson('/api/quotes', $this->quotePayload($deal, [
            ['product_id' => $product->id, 'quantity' => 3, 'unit_price' => 1000],
        ]))->assertCreated();
        $id = $created->json('data.id');
        $itemId = $created->json('data.items.0.id');

        // 作成後に商品名・単価・自社情報・企業の住所を変える
        $product->forceFill(['name' => '改名後', 'unit_price' => 9999])->save();
        $this->putJson('/api/company-settings', [
            'name' => '会社X', 'invoice_registration_number' => 'T1234567890123', 'bank_account' => '振込先X', 'lock_version' => 0,
        ])->assertStatus(403);
        $this->app['db']->table('company_settings')->update(['name' => '会社X']);
        Company::query()->findOrFail($deal->company_id)->forceFill(['address' => '大阪府B'])->save();

        $this->putJson("/api/quotes/{$id}", [
            ...$this->quotePayload($deal, [['id' => $itemId, 'product_id' => $product->id, 'quantity' => 4, 'unit_price' => 1000]], ['subject' => '件名だけ変更']),
            'lock_version' => 0,
        ])
            ->assertOk()
            ->assertJsonPath('data.number', $created->json('data.number'))
            ->assertJsonPath('data.subject', '件名だけ変更')
            ->assertJsonPath('data.lock_version', 1)
            ->assertJsonPath('data.items.0.name', '商品A')
            ->assertJsonPath('data.items.0.amount', 4000)
            ->assertJsonPath('data.subtotal', 4000)
            ->assertJsonPath('data.customer.address', '東京都A')
            ->assertJsonPath('data.issuer.name', '（未設定）');
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'quote', 'auditable_id' => $id, 'action' => 2]);
    }

    public function test_商品を選び直した行は商品マスタの今の値を写す(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $productA = $this->createProduct();
        $productB = $this->createProduct(['code' => 'P-002', 'name' => '商品B', 'unit_price' => 2000]);
        $this->actingAs($sales);
        $created = $this->postJson('/api/quotes', $this->quotePayload($deal, [
            ['product_id' => $productA->id, 'quantity' => 1, 'unit_price' => 1000],
        ]))->assertCreated();

        $this->putJson('/api/quotes/'.$created->json('data.id'), [
            ...$this->quotePayload($deal, [
                ['id' => $created->json('data.items.0.id'), 'product_id' => $productB->id, 'quantity' => 1, 'unit_price' => 2000],
            ]),
            'lock_version' => 0,
        ])
            ->assertOk()
            ->assertJsonPath('data.items.0.name', '商品B')
            ->assertJsonPath('data.items.0.product_code', 'P-002');
    }

    public function test_ほかの見積の明細は指定できない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $first = $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem()]))->assertCreated();
        $second = $this->createQuoteVia($deal);

        $this->putJson("/api/quotes/{$second}", [
            ...$this->quotePayload($deal, [['id' => $first->json('data.items.0.id'), ...$this->freeItem()]]),
            'lock_version' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors('items.0.id');
    }

    // TC-088
    public function test_提出すると提出済みになり商談が見積提出へ進む(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal);

        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.status', QuoteStatus::Submitted->value)
            ->assertJsonPath('data.lock_version', 1)
            ->assertJsonPath('data.can.update', false)
            ->assertJsonPath('data.can.revise', true);

        $deal->refresh();
        $this->assertSame(DealStage::QuoteSubmitted, $deal->stage);
        $this->assertSame(1, $deal->lock_version);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'quote', 'auditable_id' => $id, 'action' => 4]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'deal', 'auditable_id' => $deal->id, 'action' => 4]);
    }

    // TC-089
    public function test_交渉中の商談は提出してもステージが変わらない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $deal->forceFill(['stage' => DealStage::Negotiation])->save();
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal);

        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])->assertOk();

        $this->assertSame(DealStage::Negotiation, $deal->refresh()->stage);
    }

    // TC-090
    public function test_提出済みは更新も削除もできない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal);
        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])->assertOk();

        $this->putJson("/api/quotes/{$id}", [...$this->quotePayload($deal, [$this->freeItem()]), 'lock_version' => 1])->assertStatus(422);
        $this->deleteJson("/api/quotes/{$id}")->assertStatus(422);
        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 1])->assertStatus(422);
        $this->assertDatabaseHas('quotes', ['id' => $id]);
    }

    public function test_下書きは削除でき履歴に残る(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal);

        $this->deleteJson("/api/quotes/{$id}")->assertNoContent();

        $this->assertDatabaseMissing('quotes', ['id' => $id]);
        $this->assertDatabaseCount('quote_items', 0);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'quote', 'auditable_id' => $id, 'action' => 3]);
    }

    // TC-091
    public function test_新しい版は番号に版が付き元は旧版になる(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $first = $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem(2, 500)], ['notes' => '備考']))->assertCreated();
        $id = $first->json('data.id');
        $number = $first->json('data.number');
        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])->assertOk();
        // 版を作る前に企業の住所が変わった場合、新しい版は今の住所を写す
        Company::query()->findOrFail($deal->company_id)->forceFill(['address' => '大阪府B'])->save();

        $this->postJson("/api/quotes/{$id}/revise")
            ->assertCreated()
            ->assertJsonPath('data.number', "{$number}-2")
            ->assertJsonPath('data.base_number', $number)
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.status', QuoteStatus::Draft->value)
            ->assertJsonPath('data.owner.id', $sales->id)
            ->assertJsonPath('data.notes', '備考')
            ->assertJsonPath('data.total', 1100)
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.customer.address', '大阪府B')
            ->assertJsonCount(2, 'data.versions');

        $old = Quote::query()->findOrFail($id);
        $this->assertSame(QuoteStatus::Superseded, $old->status);
        $this->assertSame(2, $old->lock_version);
        $this->assertSame('東京都A', $old->customer_address);
        $this->assertDatabaseHas('quotes', ['number' => "{$number}-2", 'version' => 2]);

        // 旧版は更新・提出・再度の改版ができず、一覧には既定で出ない
        $this->postJson("/api/quotes/{$id}/revise")->assertStatus(422);
        $this->getJson('/api/quotes')->assertJsonCount(1, 'data')->assertJsonPath('data.0.number', "{$number}-2");
        $this->getJson('/api/quotes?include_superseded=1')->assertJsonCount(2, 'data');
    }

    // TC-093
    public function test_旧版でも見積書を取得できる(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal);
        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])->assertOk();
        $this->postJson("/api/quotes/{$id}/revise")->assertCreated();

        $this->get("/api/quotes/{$id}/pdf")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    // TC-096・TC-097（文字の確認は動作確認で見積書を開いて行う。ここではテンプレートの出力と生成を確かめる）
    public function test_見積書は保存した値だけで作られ_下書きだけ透かしが入る(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->app['db']->table('company_settings')->update([
            'name' => '会社X', 'invoice_registration_number' => 'T1234567890123', 'bank_account' => '振込先X',
        ]);
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal, [$this->freeItem(3, 1000, '作業費')]);

        $draft = $this->get("/api/quotes/{$id}/pdf");
        $draft->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="'.Quote::query()->findOrFail($id)->number.'.pdf"');
        $draftPdf = (string) $draft->getContent();
        $this->assertStringStartsWith('%PDF', $draftPdf);

        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])->assertOk();
        // 作成後に自社情報と企業の住所を変えても、元の値は作成時のまま
        $this->app['db']->table('company_settings')->update(['name' => '別の会社']);
        Company::query()->findOrFail($deal->company_id)->forceFill(['address' => '大阪府B', 'name' => '別の企業'])->save();
        $html = view('pdf.quote', ['quote' => Quote::query()->with('items')->findOrFail($id)])->render();
        foreach (['会社X', 'T1234567890123', '振込先X', '東京都A', '株式会社テスト 御中', '作業費', '¥3,000', '¥300', '¥3,300'] as $expected) {
            $this->assertStringContainsString($expected, $html);
        }
        $this->assertStringNotContainsString('別の会社', $html);
        $this->assertStringNotContainsString('大阪府B', $html);

        // 透かしのない提出済みは、下書きよりサイズが小さい
        $submittedPdf = (string) $this->get("/api/quotes/{$id}/pdf")->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF', $submittedPdf);
        $this->assertLessThan(strlen($draftPdf), strlen($submittedPdf));
    }

    // TC-094
    public function test_年が変わると連番は0001から振り直す(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $action = app(CreateQuoteAction::class);
        $attributes = [
            'subject' => '件名',
            'issue_date' => '2026-12-31',
            'valid_until' => '2027-01-30',
            'notes' => null,
            'items' => [['id' => null, 'product_id' => null, 'name' => '作業費', 'quantity' => 1, 'unit_price' => 1000]],
        ];

        $this->assertSame('Q-2026-0001', $action($deal->id, $attributes, Carbon::parse('2026-12-31 23:59:00'))->number);
        $this->assertSame('Q-2026-0002', $action($deal->id, $attributes, Carbon::parse('2026-12-31 23:59:30'))->number);
        $this->assertSame('Q-2027-0001', $action($deal->id, $attributes, Carbon::parse('2027-01-01 00:00:00'))->number);
    }

    // TC-200
    public function test_連番が9999の次は5桁になる(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->app['db']->table('document_sequences')->insert(['type' => 1, 'year' => now()->year, 'last_number' => 9999]);
        $this->actingAs($sales);

        $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem()]))
            ->assertCreated()
            ->assertJsonPath('data.number', 'Q-'.now()->year.'-10000');
    }

    // TC-098
    public function test_担当外の営業は作成も更新も提出も改版も削除もできない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $other = $this->createUser(UserRole::Sales, 'other@example.com');
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal);
        $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem()]))->assertCreated();

        $this->actingAs($other);
        $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem()]))->assertForbidden();
        $this->putJson("/api/quotes/{$id}", [...$this->quotePayload($deal, [$this->freeItem()]), 'lock_version' => 0])->assertForbidden();
        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])->assertForbidden();
        $this->postJson("/api/quotes/{$id}/revise")->assertForbidden();
        $this->deleteJson("/api/quotes/{$id}")->assertForbidden();
        $this->getJson("/api/quotes/{$id}")
            ->assertOk()
            ->assertJsonPath('data.can.update', false)
            ->assertJsonPath('data.can.submit', false)
            ->assertJsonPath('data.can.pdf', true);
        $this->assertDatabaseCount('quotes', 2);
    }

    public function test_管理者は担当外でも操作でき閲覧のみは作成できない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $admin = $this->createUser(UserRole::Admin, 'admin@example.com');
        $viewer = $this->createUser(UserRole::Viewer, 'viewer@example.com');

        $this->actingAs($admin);
        $id = $this->createQuoteVia($deal);
        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])->assertOk();

        $this->actingAs($viewer);
        $this->postJson('/api/quotes', $this->quotePayload($deal, [$this->freeItem()]))->assertForbidden();
        $this->getJson("/api/quotes/{$id}")->assertOk()->assertJsonPath('data.owner.id', $sales->id);
        $this->get("/api/quotes/{$id}/pdf")->assertOk();
    }

    public function test_古い版での更新と提出は409になる(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal);

        $this->putJson("/api/quotes/{$id}", [...$this->quotePayload($deal, [$this->freeItem()]), 'lock_version' => 5])->assertStatus(409);
        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 5])->assertStatus(409);
        $this->assertSame(QuoteStatus::Draft, Quote::query()->findOrFail($id)->status);
    }

    // TC-194
    public function test_受注の商談に残った下書きは提出も更新もできない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal);
        $deal->forceFill(['stage' => DealStage::Won])->save();

        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])
            ->assertStatus(422)
            ->assertJsonPath('message', 'この商談は終了しています');
        $this->putJson("/api/quotes/{$id}", [...$this->quotePayload($deal, [$this->freeItem()]), 'lock_version' => 0])->assertStatus(422);
        $this->getJson("/api/quotes/{$id}")->assertJsonPath('data.can.submit', false)->assertJsonPath('data.can.update', false);
    }

    // TC-195
    public function test_失注の商談では改版できない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal);
        $this->postJson("/api/quotes/{$id}/submit", ['lock_version' => 0])->assertOk();
        $deal->forceFill(['stage' => DealStage::Lost])->save();

        $this->postJson("/api/quotes/{$id}/revise")->assertStatus(422)->assertJsonPath('message', 'この商談は終了しています');
    }

    // TC-057
    public function test_失注にすると提出済みの見積が失注になり下書きはそのまま(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $submitted = $this->createQuoteVia($deal);
        $this->postJson("/api/quotes/{$submitted}/submit", ['lock_version' => 0])->assertOk();
        $draft = $this->createQuoteVia($deal);

        $this->postJson("/api/deals/{$deal->id}/lose", ['lost_reason' => 2])->assertOk();

        $lost = Quote::query()->findOrFail($submitted);
        $this->assertSame(QuoteStatus::Lost, $lost->status);
        $this->assertSame(2, $lost->lock_version);
        $this->assertSame(QuoteStatus::Draft, Quote::query()->findOrFail($draft)->status);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'quote', 'auditable_id' => $submitted, 'action' => 4]);
    }

    // TC-063
    public function test_見積がある商談は削除できない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $this->createQuoteVia($deal);

        $this->deleteJson("/api/deals/{$deal->id}")->assertStatus(422);
        $this->assertDatabaseHas('deals', ['id' => $deal->id]);
    }

    // TC-204a
    public function test_見積がある商談の企業は変更できない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $other = $this->createCompany($sales, ['name' => '別会社']);
        $this->actingAs($sales);
        $this->createQuoteVia($deal);

        $this->putJson("/api/deals/{$deal->id}", [
            'company_id' => $other->id, 'name' => $deal->name, 'amount' => 0, 'stage' => 3, 'lock_version' => 0,
        ])->assertStatus(422)->assertJsonValidationErrors('company_id');
        $this->assertNotSame($other->id, $deal->refresh()->company_id);
    }

    // TC-076
    public function test_見積明細がある商品は削除できない(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $admin = $this->createUser(UserRole::Admin, 'admin@example.com');
        $product = $this->createProduct();
        $this->actingAs($sales);
        $this->postJson('/api/quotes', $this->quotePayload($deal, [
            ['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 1000],
        ]))->assertCreated();

        $this->actingAs($admin);
        $this->deleteJson("/api/products/{$product->id}")->assertStatus(422);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_商談詳細と企業の見積タブと一覧に見積が出る(): void
    {
        [$sales, $deal] = $this->salesWithDeal();
        $this->actingAs($sales);
        $id = $this->createQuoteVia($deal);

        $this->getJson("/api/deals/{$deal->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.quotes')
            ->assertJsonPath('data.quotes.0.id', $id)
            ->assertJsonPath('data.can.createQuote', true);
        $this->getJson("/api/companies/{$deal->company_id}/quotes")->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/companies/{$deal->company_id}")->assertJsonPath('data.counts.quotes', 1);
        $this->getJson('/api/quotes?q=導入')->assertJsonCount(1, 'data');
        $this->getJson('/api/quotes?q=存在しない')->assertJsonCount(0, 'data');
        $this->getJson('/api/quotes?status=2')->assertJsonCount(0, 'data');
        $this->getJson('/api/quotes?sort=password')->assertOk();
    }
}
