<?php

namespace Tests\Feature\Contact;

use App\Enums\ActivityType;
use App\Enums\CompanyStatus;
use App\Enums\UserRole;
use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\User;
use Tests\Feature\Auth\AuthTestCase;

class ContactTest extends AuthTestCase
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
    private function createContact(Company $company, array $attributes = []): Contact
    {
        return Contact::query()->create([
            'company_id' => $company->id,
            'name' => '山田太郎',
            ...$attributes,
        ])->refresh();
    }

    // TC-042
    public function test_担当者を作成し更新できる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $this->actingAs($sales);

        $id = $this->postJson('/api/contacts', [
            'company_id' => $company->id,
            'name' => '山田太郎',
            'department' => '営業部',
            'title' => '部長',
            'email' => 'yamada@example.com',
            'phone' => '03-0000-0000',
            'memo' => 'メモ',
        ])
            ->assertCreated()
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.lock_version', 0)
            ->assertJsonPath('data.can.update', true)
            ->json('data.id');

        $this->putJson("/api/contacts/{$id}", ['name' => '山田次郎', 'lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.name', '山田次郎')
            ->assertJsonPath('data.lock_version', 1);

        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'contact', 'auditable_id' => $id, 'action' => 1]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'contact', 'auditable_id' => $id, 'action' => 2]);
    }

    public function test_氏名が空や51文字だと作成できずメールの形式も検証する(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $this->actingAs($sales);

        $this->postJson('/api/contacts', ['company_id' => $company->id, 'name' => ''])->assertJsonValidationErrors('name');
        $this->postJson('/api/contacts', ['company_id' => $company->id, 'name' => str_repeat('あ', 51)])->assertJsonValidationErrors('name');
        $this->postJson('/api/contacts', ['company_id' => $company->id, 'name' => str_repeat('あ', 50)])->assertCreated();
        $this->postJson('/api/contacts', ['company_id' => $company->id, 'name' => 'A', 'email' => 'bad'])->assertJsonValidationErrors('email');
        $this->postJson('/api/contacts', ['name' => 'A'])->assertJsonValidationErrors('company_id');
    }

    public function test_アーカイブ済みの企業には担当者を作れない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales, ['archived_at' => now()]);
        $this->actingAs($sales);

        $this->postJson('/api/contacts', ['company_id' => $company->id, 'name' => 'A'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('company_id');
        $this->assertDatabaseCount('contacts', 0);
    }

    // TC-043
    public function test_担当外の営業は担当者を更新・削除・アーカイブできない(): void
    {
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $contact = $this->createContact($this->createCompany($salesB));
        $this->actingAs($salesA);

        $this->getJson("/api/contacts/{$contact->id}")
            ->assertOk()
            ->assertJsonPath('data.can.update', false)
            ->assertJsonPath('data.can.delete', false)
            ->assertJsonPath('data.can.archive', false);
        $this->putJson("/api/contacts/{$contact->id}", ['name' => '変更後', 'lock_version' => 0])->assertForbidden();
        $this->deleteJson("/api/contacts/{$contact->id}")->assertForbidden();
        $this->postJson("/api/contacts/{$contact->id}/archive")->assertForbidden();

        $this->assertSame('山田太郎', $contact->refresh()->name);
        $this->assertNull($contact->archived_at);
    }

    public function test_管理者は担当外の担当者も更新でき閲覧のみは作成も更新もできない(): void
    {
        $company = $this->createCompany($this->createUser(UserRole::Sales));
        $contact = $this->createContact($company);

        $this->actingAs($this->createUser(UserRole::Admin, 'admin@example.com'));
        $this->putJson("/api/contacts/{$contact->id}", ['name' => '変更後', 'lock_version' => 0])->assertOk();

        $this->actingAs($this->createUser(UserRole::Viewer, 'v@example.com'));
        $this->postJson('/api/contacts', ['company_id' => $company->id, 'name' => 'A'])->assertForbidden();
        $this->putJson("/api/contacts/{$contact->id}", ['name' => '再変更', 'lock_version' => 1])->assertForbidden();
    }

    public function test_古い版で更新すると409になる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $contact = $this->createContact($this->createCompany($sales));
        $this->actingAs($sales);

        $this->putJson("/api/contacts/{$contact->id}", ['name' => '一回目', 'lock_version' => 0])->assertOk();
        $this->putJson("/api/contacts/{$contact->id}", ['name' => '古い版', 'lock_version' => 0])->assertStatus(409);

        $this->assertSame('一回目', $contact->refresh()->name);
    }

    // TC-204b
    public function test_所属企業は更新で変えられない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $companyX = $this->createCompany($sales, ['name' => 'X社']);
        $companyY = $this->createCompany($sales, ['name' => 'Y社']);
        $contact = $this->createContact($companyX);
        $this->actingAs($sales);

        $this->putJson("/api/contacts/{$contact->id}", [
            'company_id' => $companyY->id, 'name' => '変更後', 'lock_version' => 0,
        ])
            ->assertOk()
            ->assertJsonPath('data.company.id', $companyX->id);

        $this->assertSame($companyX->id, $contact->refresh()->company_id);
    }

    // TC-044
    public function test_活動メモが参照する担当者は削除できずアーカイブできる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $contact = $this->createContact($company);
        Activity::query()->create([
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'user_id' => $sales->id,
            'type' => ActivityType::Visit,
            'occurred_at' => now(),
            'content' => '訪問した',
        ]);
        $this->actingAs($sales);

        $this->deleteJson("/api/contacts/{$contact->id}")
            ->assertStatus(422)
            ->assertJsonPath('message', '関連するデータがあるため削除できません。アーカイブしてください');
        $this->assertDatabaseHas('contacts', ['id' => $contact->id]);

        $this->postJson("/api/contacts/{$contact->id}/archive")
            ->assertOk()
            ->assertJsonPath('data.can.unarchive', true);
        $this->postJson("/api/contacts/{$contact->id}/archive")->assertStatus(422);
        $this->postJson("/api/contacts/{$contact->id}/unarchive")->assertOk()->assertJsonPath('data.archived_at', null);
        $this->postJson("/api/contacts/{$contact->id}/unarchive")->assertStatus(422);
    }

    public function test_参照のない担当者は削除できる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $contact = $this->createContact($this->createCompany($sales));
        $this->actingAs($sales);

        $this->deleteJson("/api/contacts/{$contact->id}")->assertNoContent();

        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'contact', 'auditable_id' => $contact->id, 'action' => 3]);
    }

    // TC-205（担当者だけがある企業・活動メモだけがある企業）
    public function test_担当者または活動メモだけがある企業は削除できず件数が実数になる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $withContact = $this->createCompany($sales, ['name' => '担当者あり']);
        $this->createContact($withContact);
        $withActivity = $this->createCompany($sales, ['name' => '活動メモあり']);
        Activity::query()->create([
            'company_id' => $withActivity->id,
            'user_id' => $sales->id,
            'type' => ActivityType::Phone,
            'occurred_at' => now(),
            'content' => '電話した',
        ]);
        $this->actingAs($sales);

        $this->deleteJson("/api/companies/{$withContact->id}")->assertStatus(422);
        $this->deleteJson("/api/companies/{$withActivity->id}")->assertStatus(422);
        $this->getJson("/api/companies/{$withContact->id}")
            ->assertJsonPath('data.counts.contacts', 1)
            ->assertJsonPath('data.counts.activities', 0);
        $this->getJson("/api/companies/{$withActivity->id}")
            ->assertJsonPath('data.counts.contacts', 0)
            ->assertJsonPath('data.counts.activities', 1);
    }

    public function test_企業ごとと検索の一覧でアーカイブを除いて名前順に返す(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $other = $this->createCompany($sales, ['name' => '別会社']);
        $this->createContact($company, ['name' => 'B']);
        $this->createContact($company, ['name' => 'A', 'email' => 'a@example.com']);
        $this->createContact($company, ['name' => 'C', 'archived_at' => now()]);
        $this->createContact($other, ['name' => 'D']);
        $this->actingAs($sales);

        $this->getJson("/api/companies/{$company->id}/contacts")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'A');
        $this->getJson("/api/companies/{$company->id}/contacts?include_archived=1")->assertJsonCount(3, 'data');
        $this->getJson('/api/contacts?company_id='.$other->id)->assertJsonCount(1, 'data');
        $this->getJson('/api/contacts?q=a@example')->assertJsonCount(1, 'data');
        $this->getJson('/api/contacts')->assertJsonCount(3, 'data');
    }

    public function test_存在しない担当者は404になる(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));

        $this->getJson('/api/contacts/'.str_repeat('0', 26))->assertNotFound();
    }
}
