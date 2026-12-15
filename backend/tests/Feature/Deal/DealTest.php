<?php

namespace Tests\Feature\Deal;

use App\Enums\ActivityType;
use App\Enums\CompanyStatus;
use App\Enums\DealStage;
use App\Enums\LostReason;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Support\Carbon;
use Tests\Feature\Auth\AuthTestCase;

class DealTest extends AuthTestCase
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createCompany(User $owner, array $attributes = []): Company
    {
        return Company::query()->create([
            'name' => '株式会社テスト',
            'status' => CompanyStatus::Prospect,
            'owner_id' => $owner->id,
            ...$attributes,
        ])->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createDeal(Company $company, User $owner, array $attributes = []): Deal
    {
        return Deal::query()->create([
            'company_id' => $company->id,
            'owner_id' => $owner->id,
            'name' => '新規導入',
            'amount' => 100000,
            'stage' => DealStage::Proposal,
            ...$attributes,
        ])->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function payload(Company $company, array $attributes = []): array
    {
        return [
            'company_id' => $company->id,
            'name' => '新規導入',
            'amount' => 100000,
            'stage' => DealStage::FirstContact->value,
            ...$attributes,
        ];
    }

    // TC-049
    public function test_商談を作成し更新でき操作履歴に残る(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $contact = Contact::query()->create(['company_id' => $company->id, 'name' => '山田']);
        $this->actingAs($sales);

        $id = $this->postJson('/api/deals', $this->payload($company, [
            'contact_id' => $contact->id,
            'expected_close_date' => '2026-12-31',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.owner.id', $sales->id)
            ->assertJsonPath('data.contact.id', $contact->id)
            ->assertJsonPath('data.stage', 1)
            ->assertJsonPath('data.expected_close_date', '2026-12-31')
            ->assertJsonPath('data.lock_version', 0)
            ->assertJsonPath('data.can.update', true)
            ->json('data.id');

        $this->putJson("/api/deals/{$id}", [...$this->payload($company, ['name' => '更新後', 'stage' => 2]), 'lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.name', '更新後')
            ->assertJsonPath('data.stage', 2)
            ->assertJsonPath('data.lock_version', 1);

        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'deal', 'auditable_id' => $id, 'action' => 1]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'deal', 'auditable_id' => $id, 'action' => 2]);
    }

    // TC-050
    public function test_受注と失注のステージでは作成も更新もできない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $deal = $this->createDeal($company, $sales);
        $this->actingAs($sales);

        foreach ([DealStage::Won, DealStage::Lost] as $stage) {
            $this->postJson('/api/deals', $this->payload($company, ['stage' => $stage->value]))
                ->assertStatus(422)
                ->assertJsonValidationErrors('stage');
            $this->putJson("/api/deals/{$deal->id}", [...$this->payload($company, ['stage' => $stage->value]), 'lock_version' => 0])
                ->assertStatus(422)
                ->assertJsonValidationErrors('stage');
        }
        $this->assertDatabaseCount('deals', 1);
    }

    // TC-051
    public function test_見込み金額は0から999999999まで(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $this->actingAs($sales);

        $this->postJson('/api/deals', $this->payload($company, ['amount' => 999999999]))->assertCreated();
        $this->postJson('/api/deals', $this->payload($company, ['amount' => 0]))->assertCreated();
        $this->postJson('/api/deals', $this->payload($company, ['amount' => 1000000000]))->assertJsonValidationErrors('amount');
        $this->postJson('/api/deals', $this->payload($company, ['amount' => -1]))->assertJsonValidationErrors('amount');
        $this->postJson('/api/deals', $this->payload($company, ['name' => '']))->assertJsonValidationErrors('name');
        $this->postJson('/api/deals', $this->payload($company, ['name' => str_repeat('あ', 101)]))->assertJsonValidationErrors('name');
        $this->assertDatabaseCount('deals', 2);
    }

    // TC-040
    public function test_アーカイブした企業では商談を作成できない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales, ['archived_at' => now()]);
        $this->actingAs($sales);

        $this->postJson('/api/deals', $this->payload($company))
            ->assertStatus(422)
            ->assertJsonValidationErrors('company_id');
        $this->assertDatabaseCount('deals', 0);
    }

    // TC-204・TC-204d（商談側）
    public function test_別の企業とアーカイブした担当者は指定できない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $companyX = $this->createCompany($sales, ['name' => 'X社']);
        $companyY = $this->createCompany($sales, ['name' => 'Y社']);
        $contactY = Contact::query()->create(['company_id' => $companyY->id, 'name' => 'Y担当']);
        $archived = Contact::query()->create(['company_id' => $companyX->id, 'name' => 'X休眠', 'archived_at' => now()]);
        $deal = $this->createDeal($companyX, $sales);
        $this->actingAs($sales);

        $this->postJson('/api/deals', $this->payload($companyX, ['contact_id' => $contactY->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('contact_id');
        $this->putJson("/api/deals/{$deal->id}", [...$this->payload($companyX, ['contact_id' => $contactY->id]), 'lock_version' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors('contact_id');
        $this->postJson('/api/deals', $this->payload($companyX, ['contact_id' => $archived->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('contact_id');
        $this->assertDatabaseCount('deals', 1);
    }

    // TC-052・TC-219（ステージ変更の部分）
    public function test_ステージを変更でき操作履歴に前後が残る(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $deal = $this->createDeal($this->createCompany($sales), $sales);
        $this->actingAs($sales);

        $this->patchJson("/api/deals/{$deal->id}/stage", ['stage' => 5, 'lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.stage', 5)
            ->assertJsonPath('data.lock_version', 1);

        $log = AuditLog::query()->where('auditable_id', $deal->id)->where('action', 4)->firstOrFail();
        $this->assertSame(3, $log->before['stage']);
        $this->assertSame(5, $log->after['stage']);
    }

    // TC-054
    public function test_ステージを受注にはできない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $deal = $this->createDeal($this->createCompany($sales), $sales);
        $this->actingAs($sales);

        $this->patchJson("/api/deals/{$deal->id}/stage", ['stage' => 6, 'lock_version' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors('stage');
        $this->assertSame(DealStage::Proposal, $deal->refresh()->stage);
    }

    // TC-055
    public function test_担当外の営業はボードのカードを動かせず_ap_iも403(): void
    {
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $deal = $this->createDeal($this->createCompany($salesB), $salesB);
        $this->actingAs($salesA);

        $this->getJson('/api/deals/board')
            ->assertOk()
            ->assertJsonPath('data.2.cards.0.id', $deal->id)
            ->assertJsonPath('data.2.cards.0.can.changeStage', false);
        $this->patchJson("/api/deals/{$deal->id}/stage", ['stage' => 5, 'lock_version' => 0])->assertForbidden();
        $this->putJson("/api/deals/{$deal->id}", [...$this->payload($deal->company), 'lock_version' => 0])->assertForbidden();
        $this->postJson("/api/deals/{$deal->id}/lose", ['lost_reason' => 1])->assertForbidden();
        $this->postJson("/api/deals/{$deal->id}/archive")->assertForbidden();
        $this->deleteJson("/api/deals/{$deal->id}")->assertForbidden();

        $this->assertSame(DealStage::Proposal, $deal->refresh()->stage);
    }

    public function test_閲覧のみは作成できず管理者は担当外も操作できる(): void
    {
        $sales = $this->createUser(UserRole::Sales, 'a@example.com');
        $company = $this->createCompany($sales);
        $deal = $this->createDeal($company, $sales);

        $this->actingAs($this->createUser(UserRole::Viewer, 'v@example.com'));
        $this->postJson('/api/deals', $this->payload($company))->assertForbidden();

        $this->actingAs($this->createUser(UserRole::Admin, 'admin@example.com'));
        $this->patchJson("/api/deals/{$deal->id}/stage", ['stage' => 5, 'lock_version' => 0])->assertOk();
    }

    // TC-056
    public function test_古い版で更新・ステージ変更すると409になる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $deal = $this->createDeal($this->createCompany($sales), $sales);
        $this->actingAs($sales);

        $this->patchJson("/api/deals/{$deal->id}/stage", ['stage' => 4, 'lock_version' => 0])->assertOk();

        $this->patchJson("/api/deals/{$deal->id}/stage", ['stage' => 5, 'lock_version' => 0])
            ->assertStatus(409)
            ->assertJsonPath('message', 'ほかのユーザーが先に更新しました。画面を再読み込みしてから、もう一度操作してください');
        $this->putJson("/api/deals/{$deal->id}", [...$this->payload($deal->company, ['name' => '古い版']), 'lock_version' => 0])
            ->assertStatus(409);
        $this->assertSame(DealStage::QuoteSubmitted, $deal->refresh()->stage);
        $this->assertSame('新規導入', $deal->name);
    }

    // TC-057（見積の失注化は QuoteTest で確認）
    public function test_理由を選んで失注にできる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $deal = $this->createDeal($this->createCompany($sales), $sales, ['stage' => DealStage::Negotiation]);
        $this->actingAs($sales);

        $this->postJson("/api/deals/{$deal->id}/lose", ['lost_reason' => LostReason::Competitor->value, 'lost_note' => '他社に決定'])
            ->assertOk()
            ->assertJsonPath('data.stage', 7)
            ->assertJsonPath('data.lost_reason', 2)
            ->assertJsonPath('data.lost_note', '他社に決定')
            ->assertJsonPath('data.closed_on', now()->toDateString())
            ->assertJsonPath('data.can.update', false)
            ->assertJsonPath('data.can.lose', false)
            ->assertJsonPath('data.lock_version', 1);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'deal', 'auditable_id' => $deal->id, 'action' => 4]);
    }

    // TC-058
    public function test_失注は理由が必須で補足は500文字まで(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $deal = $this->createDeal($this->createCompany($sales), $sales);
        $this->actingAs($sales);

        $this->postJson("/api/deals/{$deal->id}/lose", [])->assertStatus(422)->assertJsonValidationErrors('lost_reason');
        $this->postJson("/api/deals/{$deal->id}/lose", ['lost_reason' => 9])->assertJsonValidationErrors('lost_reason');
        $this->postJson("/api/deals/{$deal->id}/lose", ['lost_reason' => 1, 'lost_note' => str_repeat('あ', 501)])
            ->assertJsonValidationErrors('lost_note');
        $this->assertSame(DealStage::Proposal, $deal->refresh()->stage);

        $this->postJson("/api/deals/{$deal->id}/lose", ['lost_reason' => 1, 'lost_note' => str_repeat('あ', 500)])->assertOk();
    }

    // TC-059
    public function test_失注の取り消しは管理者だけで失注の商談だけ(): void
    {
        $sales = $this->createUser(UserRole::Sales, 'a@example.com');
        $lost = $this->createDeal($this->createCompany($sales), $sales, [
            'stage' => DealStage::Lost,
            'lost_reason' => LostReason::Price,
            'lost_note' => '高い',
            'closed_on' => now()->toDateString(),
        ]);
        $open = $this->createDeal($lost->company, $sales);

        $this->actingAs($sales);
        $this->getJson("/api/deals/{$lost->id}")->assertJsonPath('data.can.reopen', false);
        $this->postJson("/api/deals/{$lost->id}/reopen", ['stage' => 3])->assertForbidden();

        $this->actingAs($this->createUser(UserRole::Admin, 'admin@example.com'));
        $this->getJson("/api/deals/{$lost->id}")->assertJsonPath('data.can.reopen', true);
        $this->postJson("/api/deals/{$lost->id}/reopen", ['stage' => 6])->assertStatus(422)->assertJsonValidationErrors('stage');
        $this->postJson("/api/deals/{$lost->id}/reopen", ['stage' => 3])
            ->assertOk()
            ->assertJsonPath('data.stage', 3)
            ->assertJsonPath('data.lost_reason', null)
            ->assertJsonPath('data.lost_note', null)
            ->assertJsonPath('data.closed_on', null)
            ->assertJsonPath('data.can.reopen', false);
        $this->postJson("/api/deals/{$open->id}/reopen", ['stage' => 3])->assertStatus(422);
    }

    // TC-060
    public function test_受注と失注の商談は更新・ステージ変更・失注にできない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $won = $this->createDeal($company, $sales, ['stage' => DealStage::Won, 'closed_on' => now()->toDateString()]);
        $this->actingAs($sales);

        $this->putJson("/api/deals/{$won->id}", [...$this->payload($company), 'lock_version' => 0])
            ->assertStatus(422)
            ->assertJsonPath('message', 'この商談は終了しています');
        $this->patchJson("/api/deals/{$won->id}/stage", ['stage' => 3, 'lock_version' => 0])->assertStatus(422);
        $this->postJson("/api/deals/{$won->id}/lose", ['lost_reason' => 1])->assertStatus(422);
        $this->getJson("/api/deals/{$won->id}")
            ->assertJsonPath('data.can.update', false)
            ->assertJsonPath('data.can.changeStage', false)
            ->assertJsonPath('data.can.lose', false);
        $this->assertSame(DealStage::Won, $won->refresh()->stage);
    }

    // TC-208
    public function test_別の人が失注にした商談を古い画面から保存すると409になる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $deal = $this->createDeal($company, $sales);
        $this->actingAs($sales);

        $this->postJson("/api/deals/{$deal->id}/lose", ['lost_reason' => 3])->assertOk();

        // 版の照合（409）は状態の確認（422）より先
        $this->putJson("/api/deals/{$deal->id}", [...$this->payload($company), 'lock_version' => 0])->assertStatus(409);
    }

    // TC-061
    public function test_ボードの受注・失注の列は直近90日だけで件数と合計も同じ範囲(): void
    {
        Carbon::setTestNow('2026-12-14 12:00:00');
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        foreach (['2026-12-14' => 100, '2026-09-16' => 200, '2026-09-15' => 400] as $date => $amount) {
            $this->createDeal($company, $sales, [
                'name' => "受注{$date}",
                'amount' => $amount,
                'stage' => DealStage::Won,
                'closed_on' => $date,
            ]);
        }
        $this->actingAs($sales);

        $this->getJson('/api/deals/board')
            ->assertOk()
            ->assertJsonCount(7, 'data')
            ->assertJsonPath('data.5.stage', 6)
            ->assertJsonPath('data.5.count', 2)
            ->assertJsonPath('data.5.total_amount', 300)
            ->assertJsonCount(2, 'data.5.cards')
            ->assertJsonPath('data.6.count', 0)
            ->assertJsonPath('data.6.total_amount', 0)
            ->assertJsonPath('data.6.has_more', false);

        Carbon::setTestNow();
    }

    // TC-062
    public function test_ボードの列の件数と合計はアーカイブを除き絞り込みを反映する(): void
    {
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $company = $this->createCompany($salesA);
        $this->createDeal($company, $salesA, ['amount' => 100, 'stage' => DealStage::Hearing]);
        $this->createDeal($company, $salesA, ['amount' => 250, 'stage' => DealStage::Hearing]);
        $this->createDeal($company, $salesB, ['amount' => 1000, 'stage' => DealStage::Hearing, 'name' => '別担当']);
        $this->createDeal($company, $salesA, ['amount' => 9999, 'stage' => DealStage::Hearing, 'archived_at' => now()]);
        $this->actingAs($salesA);

        $this->getJson('/api/deals/board')
            ->assertJsonPath('data.1.count', 3)
            ->assertJsonPath('data.1.total_amount', 1350)
            ->assertJsonPath('data.0.count', 0);
        $this->getJson('/api/deals/board?owner_id='.$salesA->id)
            ->assertJsonPath('data.1.count', 2)
            ->assertJsonPath('data.1.total_amount', 350);
        $this->getJson('/api/deals/board?q=別担当')->assertJsonPath('data.1.count', 1);
    }

    public function test_ボードのカードは50件までで続きがあることを返す(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        for ($i = 0; $i < 51; $i++) {
            $this->createDeal($company, $sales, ['amount' => 1]);
        }
        $this->actingAs($sales);

        $this->getJson('/api/deals/board')
            ->assertJsonPath('data.2.count', 51)
            ->assertJsonPath('data.2.total_amount', 51)
            ->assertJsonCount(50, 'data.2.cards')
            ->assertJsonPath('data.2.has_more', true);
    }

    public function test_表の一覧は絞り込みと並び替えができアーカイブを除く(): void
    {
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $company = $this->createCompany($salesA);
        $this->createDeal($company, $salesA, ['name' => 'B案件', 'amount' => 300, 'stage' => DealStage::Hearing]);
        $this->createDeal($company, $salesB, ['name' => 'A案件', 'amount' => 100]);
        $this->createDeal($company, $salesA, ['name' => '休眠', 'archived_at' => now()]);
        $this->actingAs($salesA);

        $this->getJson('/api/deals')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/deals?include_archived=1')->assertJsonCount(3, 'data');
        $this->getJson('/api/deals?stage=2')->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'B案件');
        $this->getJson('/api/deals?owner_id='.$salesB->id)->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'A案件');
        $this->getJson('/api/deals?q=B案')->assertJsonCount(1, 'data');
        $this->getJson('/api/deals?sort=amount')->assertJsonPath('data.0.name', 'A案件');
        $this->getJson('/api/deals?sort=-amount')->assertJsonPath('data.0.name', 'B案件');
        $this->getJson('/api/deals?sort=memo')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson("/api/companies/{$company->id}/deals")->assertOk()->assertJsonCount(3, 'data');
    }

    // R1-008（見積の部分は QuoteTest、タスクの部分は #16）
    public function test_活動メモがある商談の企業は変更できない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $companyX = $this->createCompany($sales, ['name' => 'X社']);
        $companyY = $this->createCompany($sales, ['name' => 'Y社']);
        $withActivity = $this->createDeal($companyX, $sales);
        $plain = $this->createDeal($companyX, $sales);
        Activity::query()->create([
            'company_id' => $companyX->id,
            'deal_id' => $withActivity->id,
            'user_id' => $sales->id,
            'type' => ActivityType::Phone,
            'occurred_at' => now(),
            'content' => '電話',
        ]);
        $this->actingAs($sales);

        $this->putJson("/api/deals/{$withActivity->id}", [...$this->payload($companyY), 'lock_version' => 0])
            ->assertStatus(422)
            ->assertJsonPath('message', '関連するデータがあるため企業を変更できません')
            ->assertJsonValidationErrors('company_id');
        $this->assertSame($companyX->id, $withActivity->refresh()->company_id);

        $this->putJson("/api/deals/{$plain->id}", [...$this->payload($companyY), 'lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.company.id', $companyY->id);
    }

    // TC-038・TC-044（商談の部分）
    public function test_商談がある企業と担当者は削除できず商談は活動メモがあると削除できない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $contact = Contact::query()->create(['company_id' => $company->id, 'name' => '山田']);
        $deal = $this->createDeal($company, $sales, ['contact_id' => $contact->id]);
        $this->actingAs($sales);

        $this->deleteJson("/api/companies/{$company->id}")
            ->assertStatus(422)
            ->assertJsonPath('message', '関連するデータがあるため削除できません。アーカイブしてください');
        $this->deleteJson("/api/contacts/{$contact->id}")->assertStatus(422);
        $this->getJson("/api/companies/{$company->id}")->assertJsonPath('data.counts.deals', 1);
        $this->getJson("/api/contacts/{$contact->id}")
            ->assertJsonCount(1, 'data.deals')
            ->assertJsonPath('data.deals.0.id', $deal->id);

        Activity::query()->create([
            'company_id' => $company->id,
            'deal_id' => $deal->id,
            'user_id' => $sales->id,
            'type' => ActivityType::Phone,
            'occurred_at' => now(),
            'content' => '電話',
        ]);
        $this->deleteJson("/api/deals/{$deal->id}")->assertStatus(422);
        $this->postJson("/api/deals/{$deal->id}/archive")->assertOk()->assertJsonPath('data.can.unarchive', true);
        $this->postJson("/api/deals/{$deal->id}/archive")->assertStatus(422);
        $this->postJson("/api/deals/{$deal->id}/unarchive")->assertOk()->assertJsonPath('data.archived_at', null);
    }

    public function test_参照のない商談は削除できる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $deal = $this->createDeal($this->createCompany($sales), $sales);
        $this->actingAs($sales);

        $this->deleteJson("/api/deals/{$deal->id}")->assertNoContent();

        $this->assertDatabaseMissing('deals', ['id' => $deal->id]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'deal', 'auditable_id' => $deal->id, 'action' => 3]);
    }

    public function test_存在しない商談は404になる(): void
    {
        $this->actingAs($this->createUser());

        $this->getJson('/api/deals/'.str_repeat('0', 26))->assertNotFound();
    }
}
