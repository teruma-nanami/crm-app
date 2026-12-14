<?php

namespace Tests\Feature\Activity;

use App\Enums\ActivityType;
use App\Enums\CompanyStatus;
use App\Enums\DealStage;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\User;
use Tests\Feature\Auth\AuthTestCase;

class ActivityTest extends AuthTestCase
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
     */
    private function createActivity(Company $company, User $user, array $attributes = []): Activity
    {
        return Activity::query()->create([
            'company_id' => $company->id,
            'user_id' => $user->id,
            'type' => ActivityType::Visit,
            'occurred_at' => '2026-12-01 10:00:00',
            'content' => '訪問した',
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
            'type' => ActivityType::Visit->value,
            'occurred_at' => '2026-12-14T10:00',
            'content' => '訪問した',
            ...$attributes,
        ];
    }

    // TC-045
    public function test_活動メモを作成すると企業の活動メモに新しい順で出る(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $this->createActivity($company, $sales, ['occurred_at' => '2026-12-01 10:00:00', 'content' => '古い']);
        $this->actingAs($sales);

        $this->postJson('/api/activities', $this->payload($company))
            ->assertCreated()
            ->assertJsonPath('data.type', ActivityType::Visit->value)
            ->assertJsonPath('data.user.id', $sales->id)
            ->assertJsonPath('data.occurred_at', '2026-12-14T10:00:00+09:00')
            ->assertJsonPath('data.can.update', true)
            ->assertJsonPath('data.can.delete', true);

        $this->getJson("/api/companies/{$company->id}/activities")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.content', '訪問した')
            ->assertJsonPath('data.1.content', '古い');
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'activity', 'action' => 1]);
    }

    // TC-046
    public function test_内容は2000文字まで作成できる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $this->actingAs($sales);

        $this->postJson('/api/activities', $this->payload($company, ['content' => str_repeat('あ', 2000)]))->assertCreated();
        $this->postJson('/api/activities', $this->payload($company, ['content' => str_repeat('あ', 2001)]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('content');
        $this->assertDatabaseCount('activities', 1);
    }

    public function test_種類・日時・内容の必須と種類の値を検証する(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $this->actingAs($sales);

        $this->postJson('/api/activities', ['company_id' => $company->id])
            ->assertJsonValidationErrors(['type', 'occurred_at', 'content']);
        $this->postJson('/api/activities', $this->payload($company, ['type' => 9]))->assertJsonValidationErrors('type');
        $this->postJson('/api/activities', $this->payload($company, ['occurred_at' => 'あした']))->assertJsonValidationErrors('occurred_at');
    }

    // TC-047
    public function test_他人が記録した活動メモは更新・削除できないが管理者はできる(): void
    {
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $company = $this->createCompany($salesA);
        $activity = $this->createActivity($company, $salesB);

        $this->actingAs($salesA);
        // 企業の担当営業でも、記録した本人ではないので不可
        $this->putJson("/api/activities/{$activity->id}", [...$this->payload($company), 'lock_version' => 0])->assertForbidden();
        $this->deleteJson("/api/activities/{$activity->id}")->assertForbidden();
        $this->getJson("/api/companies/{$company->id}/activities")
            ->assertJsonPath('data.0.can.update', false)
            ->assertJsonPath('data.0.can.delete', false);
        $this->assertSame('訪問した', $activity->refresh()->content);

        $this->actingAs($this->createUser(UserRole::Admin, 'admin@example.com'));
        $this->putJson("/api/activities/{$activity->id}", [...$this->payload($company, ['content' => '管理者が修正']), 'lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.content', '管理者が修正')
            ->assertJsonPath('data.lock_version', 1);
        $this->deleteJson("/api/activities/{$activity->id}")->assertNoContent();
        $this->assertDatabaseMissing('activities', ['id' => $activity->id]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'activity', 'action' => 3]);
    }

    public function test_記録した本人は更新でき古い版は409になり閲覧のみは作成できない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $activity = $this->createActivity($company, $sales);
        $this->actingAs($sales);

        $this->putJson("/api/activities/{$activity->id}", [...$this->payload($company, ['content' => '一回目']), 'lock_version' => 0])->assertOk();
        $this->putJson("/api/activities/{$activity->id}", [...$this->payload($company, ['content' => '古い版']), 'lock_version' => 0])
            ->assertStatus(409);
        $this->assertSame('一回目', $activity->refresh()->content);

        $this->actingAs($this->createUser(UserRole::Viewer, 'v@example.com'));
        $this->postJson('/api/activities', $this->payload($company))->assertForbidden();
    }

    // TC-204c（担当者の部分）
    public function test_別の企業の担当者は指定できない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $companyX = $this->createCompany($sales, ['name' => 'X社']);
        $companyY = $this->createCompany($sales, ['name' => 'Y社']);
        $contactY = Contact::query()->create(['company_id' => $companyY->id, 'name' => 'Y担当']);
        $contactX = Contact::query()->create(['company_id' => $companyX->id, 'name' => 'X担当']);
        $activity = $this->createActivity($companyX, $sales);
        $this->actingAs($sales);

        $this->postJson('/api/activities', $this->payload($companyX, ['contact_id' => $contactY->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('contact_id');
        $this->putJson("/api/activities/{$activity->id}", [...$this->payload($companyX, ['contact_id' => $contactY->id]), 'lock_version' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors('contact_id');
        $this->assertDatabaseCount('activities', 1);

        $this->postJson('/api/activities', $this->payload($companyX, ['contact_id' => $contactX->id]))
            ->assertCreated()
            ->assertJsonPath('data.contact.id', $contactX->id);
    }

    // TC-204c（商談の部分）
    public function test_別の企業の商談は指定できない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $companyX = $this->createCompany($sales, ['name' => 'X社']);
        $companyY = $this->createCompany($sales, ['name' => 'Y社']);
        $dealY = $this->createDeal($companyY, $sales);
        $dealX = $this->createDeal($companyX, $sales);
        $activity = $this->createActivity($companyX, $sales);
        $this->actingAs($sales);

        $this->postJson('/api/activities', $this->payload($companyX, ['deal_id' => $dealY->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('deal_id');
        $this->putJson("/api/activities/{$activity->id}", [...$this->payload($companyX, ['deal_id' => $dealY->id]), 'lock_version' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors('deal_id');
        $this->assertDatabaseCount('activities', 1);

        $this->postJson('/api/activities', $this->payload($companyX, ['deal_id' => $dealX->id]))
            ->assertCreated()
            ->assertJsonPath('data.deal.id', $dealX->id);
        $this->putJson("/api/activities/{$activity->id}", [...$this->payload($companyX, ['deal_id' => $dealX->id]), 'lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.deal.name', '新規導入');
    }

    public function test_更新で企業は変わらない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $companyX = $this->createCompany($sales, ['name' => 'X社']);
        $companyY = $this->createCompany($sales, ['name' => 'Y社']);
        $activity = $this->createActivity($companyX, $sales);
        $this->actingAs($sales);

        $this->putJson("/api/activities/{$activity->id}", [...$this->payload($companyY), 'lock_version' => 0])->assertOk();

        $this->assertSame($companyX->id, $activity->refresh()->company_id);
    }

    // TC-204d（活動メモ側。商談を含む）
    public function test_アーカイブした担当者とアーカイブした企業は新しく関連づけられない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $archivedContact = Contact::query()->create(['company_id' => $company->id, 'name' => 'A', 'archived_at' => now()]);
        $archivedCompany = $this->createCompany($sales, ['name' => '休眠社', 'archived_at' => now()]);
        $archivedDeal = $this->createDeal($company, $sales, ['archived_at' => now()]);
        $this->actingAs($sales);

        $this->postJson('/api/activities', $this->payload($company, ['contact_id' => $archivedContact->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('contact_id');
        $this->postJson('/api/activities', $this->payload($company, ['deal_id' => $archivedDeal->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('deal_id');
        $this->postJson('/api/activities', $this->payload($archivedCompany))
            ->assertStatus(422)
            ->assertJsonValidationErrors('company_id');
        $this->assertDatabaseCount('activities', 0);
    }

    public function test_存在しない担当者と企業は422になる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $this->actingAs($sales);

        $this->postJson('/api/activities', $this->payload($company, ['contact_id' => str_repeat('0', 26)]))
            ->assertJsonValidationErrors('contact_id');
        $this->postJson('/api/activities', [...$this->payload($company), 'company_id' => str_repeat('0', 26)])
            ->assertJsonValidationErrors('company_id');
    }

    public function test_担当者詳細に直近の活動メモが載る(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $contact = Contact::query()->create(['company_id' => $company->id, 'name' => 'A']);
        $this->createActivity($company, $sales, ['contact_id' => $contact->id]);
        $this->createActivity($company, $sales);
        $this->actingAs($sales);

        $this->getJson("/api/contacts/{$contact->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data.activities')
            ->assertJsonPath('data.activities.0.contact.id', $contact->id);
    }
}
