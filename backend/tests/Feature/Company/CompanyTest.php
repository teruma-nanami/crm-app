<?php

namespace Tests\Feature\Company;

use App\Enums\CompanyStatus;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Department;
use App\Models\User;
use Tests\Feature\Auth\AuthTestCase;

class CompanyTest extends AuthTestCase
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
     * @return array<string, mixed>
     */
    private function payload(string $name = '株式会社サンプル'): array
    {
        return ['name' => $name, 'status' => CompanyStatus::Active->value];
    }

    // TC-024
    public function test_営業が担当営業を省略して企業を作成すると自分が担当になる(): void
    {
        $sales = $this->createUser(UserRole::Sales, 'a@example.com');
        $this->actingAs($sales);

        $this->postJson('/api/companies', [...$this->payload(), 'industry' => 'IT', 'website' => 'https://example.com'])
            ->assertCreated()
            ->assertJsonPath('data.owner.id', $sales->id)
            ->assertJsonPath('data.status', CompanyStatus::Active->value)
            ->assertJsonPath('data.lock_version', 0)
            ->assertJsonPath('data.can.update', true)
            ->assertJsonPath('meta.duplicate_name', false);

        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'company', 'action' => 1]);
    }

    // TC-025
    public function test_会社名が空だと作成できない(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));

        $this->postJson('/api/companies', $this->payload(''))->assertStatus(422)->assertJsonValidationErrors('name');
        $this->assertDatabaseCount('companies', 0);
    }

    // TC-026
    public function test_会社名は100文字まで作成できる(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));

        $this->postJson('/api/companies', $this->payload(str_repeat('あ', 100)))->assertCreated();
        $this->postJson('/api/companies', $this->payload(str_repeat('あ', 101)))
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    public function test_区分と_webサイトの形式を検証する(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));

        $this->postJson('/api/companies', ['name' => 'A'])->assertJsonValidationErrors('status');
        $this->postJson('/api/companies', ['name' => 'A', 'status' => 9])->assertJsonValidationErrors('status');
        $this->postJson('/api/companies', [...$this->payload(), 'website' => 'not-a-url'])->assertJsonValidationErrors('website');
        $this->postJson('/api/companies', [...$this->payload(), 'owner_id' => str_repeat('0', 26)])->assertJsonValidationErrors('owner_id');
    }

    public function test_閲覧のみのユーザーは担当営業にできない(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));
        $viewer = $this->createUser(UserRole::Viewer, 'v@example.com');

        $this->postJson('/api/companies', [...$this->payload(), 'owner_id' => $viewer->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('owner_id');
    }

    public function test_無効なユーザーは担当営業にできない(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));
        $inactive = $this->createUser(UserRole::Sales, 'x@example.com', false);

        $this->postJson('/api/companies', [...$this->payload(), 'owner_id' => $inactive->id])
            ->assertStatus(422)
            ->assertJsonValidationErrors('owner_id');
    }

    // TC-027
    public function test_同名の企業があっても作成でき重複の印が付く(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $this->createCompany($sales, ['name' => '株式会社サンプル']);
        $this->actingAs($sales);

        $this->postJson('/api/companies', $this->payload('株式会社サンプル'))
            ->assertCreated()
            ->assertJsonPath('meta.duplicate_name', true);
        $this->assertDatabaseCount('companies', 2);
    }

    public function test_同名の確認は編集中の企業自身を数えない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales, ['name' => '株式会社サンプル']);
        $this->actingAs($sales);

        $this->getJson('/api/companies/duplicates?name='.urlencode('株式会社サンプル'))
            ->assertOk()->assertJsonPath('data.exists', true);
        $this->getJson('/api/companies/duplicates?name='.urlencode('株式会社サンプル').'&exclude_id='.$company->id)
            ->assertOk()->assertJsonPath('data.exists', false);
        $this->getJson('/api/companies/duplicates?name='.urlencode('別の会社'))
            ->assertOk()->assertJsonPath('data.exists', false);
    }

    public function test_閲覧のみは同名の確認を使えない(): void
    {
        $this->actingAs($this->createUser(UserRole::Viewer));

        $this->getJson('/api/companies/duplicates?name=A')->assertForbidden();
    }

    // TC-029
    public function test_担当外の企業は閲覧できるが操作できない表示になる(): void
    {
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $company = $this->createCompany($salesB);
        $this->actingAs($salesA);

        $this->getJson("/api/companies/{$company->id}")
            ->assertOk()
            ->assertJsonPath('data.can.update', false)
            ->assertJsonPath('data.can.delete', false)
            ->assertJsonPath('data.can.archive', false)
            ->assertJsonPath('data.can.changeOwner', false)
            ->assertJsonPath('data.counts.contacts', 0);
    }

    // TC-030
    public function test_担当外の営業は更新・削除・アーカイブできない(): void
    {
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $company = $this->createCompany($salesB);
        $this->actingAs($salesA);

        $this->putJson("/api/companies/{$company->id}", [...$this->payload('変更後'), 'lock_version' => 0])->assertForbidden();
        $this->deleteJson("/api/companies/{$company->id}")->assertForbidden();
        $this->postJson("/api/companies/{$company->id}/archive")->assertForbidden();

        $company->refresh();
        $this->assertSame('株式会社テスト', $company->name);
        $this->assertNull($company->archived_at);
        $this->assertSame(0, $company->lock_version);
    }

    // TC-031
    public function test_閲覧のみは作成も更新もできない(): void
    {
        $viewer = $this->createUser(UserRole::Viewer, 'v@example.com');
        $company = $this->createCompany($this->createUser(UserRole::Sales));
        $this->actingAs($viewer);

        $this->postJson('/api/companies', $this->payload())->assertForbidden();
        $this->putJson("/api/companies/{$company->id}", [...$this->payload('変更後'), 'lock_version' => 0])->assertForbidden();
        $this->getJson("/api/companies/{$company->id}")->assertOk()->assertJsonPath('data.can.update', false);

        $this->assertDatabaseCount('companies', 1);
        $this->assertSame('株式会社テスト', $company->refresh()->name);
    }

    // TC-032
    public function test_管理者は担当外の企業も更新できる(): void
    {
        $company = $this->createCompany($this->createUser(UserRole::Sales));
        $this->actingAs($this->createUser(UserRole::Admin, 'admin@example.com'));

        $this->putJson("/api/companies/{$company->id}", [...$this->payload('変更後'), 'lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.name', '変更後')
            ->assertJsonPath('data.lock_version', 1);
    }

    // TC-033
    public function test_担当外の営業は担当営業を自分に変えられない(): void
    {
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $company = $this->createCompany($salesA);
        $this->actingAs($salesB);

        $this->putJson("/api/companies/{$company->id}", [...$this->payload(), 'owner_id' => $salesB->id, 'lock_version' => 0])
            ->assertForbidden();
        $this->assertSame($salesA->id, $company->refresh()->owner_id);
    }

    // TC-034
    public function test_担当営業は担当を他の営業へ変更でき以後は編集できない(): void
    {
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $company = $this->createCompany($salesA);
        $this->actingAs($salesA);

        $this->putJson("/api/companies/{$company->id}", [...$this->payload(), 'owner_id' => $salesB->id, 'lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.owner.id', $salesB->id)
            ->assertJsonPath('data.can.update', false);

        $this->putJson("/api/companies/{$company->id}", [...$this->payload('再変更'), 'lock_version' => 1])->assertForbidden();
    }

    public function test_担当営業を省略した更新は担当を変えない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $this->actingAs($sales);

        $this->putJson("/api/companies/{$company->id}", [...$this->payload('変更後'), 'lock_version' => 0])
            ->assertOk()
            ->assertJsonPath('data.owner.id', $sales->id);
    }

    public function test_古い版で更新すると409になり上書きされない(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $this->actingAs($sales);

        $this->putJson("/api/companies/{$company->id}", [...$this->payload('一回目'), 'lock_version' => 0])->assertOk();
        $this->putJson("/api/companies/{$company->id}", [...$this->payload('古い版'), 'lock_version' => 0])
            ->assertStatus(409)
            ->assertJsonPath('message', 'ほかのユーザーが先に更新しました。画面を再読み込みしてから、もう一度操作してください');

        $this->assertSame('一回目', $company->refresh()->name);
    }

    // TC-181
    public function test_電話の変更が操作履歴に残る(): void
    {
        $admin = $this->createUser(UserRole::Admin);
        $company = $this->createCompany($admin, ['phone' => '03-0000-0000']);
        $this->actingAs($admin);

        $this->putJson("/api/companies/{$company->id}", [
            ...$this->payload('株式会社テスト'), 'phone' => '03-1111-1111', 'lock_version' => 0,
        ])->assertOk();

        $this->getJson('/api/audit-logs?auditable_type=company')
            ->assertOk()
            ->assertJsonPath('data.0.action', 2)
            ->assertJsonPath('data.0.auditable_id', $company->id)
            ->assertJsonPath('data.0.before.phone', '03-0000-0000')
            ->assertJsonPath('data.0.after.phone', '03-1111-1111');
    }

    // TC-035
    public function test_一覧を検索・絞り込み・ページ分けできる(): void
    {
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $this->createCompany($salesA, ['name' => 'アルファ商事', 'phone' => '03-1234-5678', 'status' => CompanyStatus::Active]);
        $this->createCompany($salesB, ['name' => 'ベータ工業', 'industry' => '製造']);
        for ($i = 1; $i <= 22; $i++) {
            $this->createCompany($salesA, ['name' => sprintf('ガンマ%02d', $i)]);
        }
        $this->actingAs($salesA);

        $this->getJson('/api/companies?q='.urlencode('アルファ'))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/companies?q=1234')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/companies?status='.CompanyStatus::Active->value)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/companies?owner_id='.$salesB->id)->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'ベータ工業');
        $this->getJson('/api/companies?industry='.urlencode('製造'))->assertOk()->assertJsonCount(1, 'data');

        $this->getJson('/api/companies')->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('meta.total', 24);
        $this->getJson('/api/companies?page=2')->assertOk()->assertJsonCount(4, 'data');
    }

    public function test_一覧を部署で絞り込み許可した列で並び替えられる(): void
    {
        $department = Department::query()->create(['name' => '営業1部']);
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesA->forceFill(['department_id' => $department->id])->save();
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $this->createCompany($salesA, ['name' => 'B社']);
        $this->createCompany($salesA, ['name' => 'A社']);
        $this->createCompany($salesB, ['name' => 'C社']);
        $this->actingAs($salesA);

        $this->getJson('/api/companies?department_id='.$department->id)->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/companies?sort=name')->assertOk()->assertJsonPath('data.0.name', 'A社');
        $this->getJson('/api/companies?sort=-name')->assertOk()->assertJsonPath('data.0.name', 'C社');
        // 許可していない列は既定の並び（エラーにも SQL にもならない）
        $this->getJson('/api/companies?sort=memo')->assertOk()->assertJsonCount(3, 'data');
    }

    // TC-037
    public function test_参照のない企業は削除できる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $this->actingAs($sales);

        $this->deleteJson("/api/companies/{$company->id}")->assertNoContent();

        $this->assertDatabaseMissing('companies', ['id' => $company->id]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'company', 'auditable_id' => $company->id, 'action' => 3]);
    }

    // TC-039
    public function test_アーカイブすると既定の一覧から消え含める指定で出る(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales);
        $this->actingAs($sales);

        $this->postJson("/api/companies/{$company->id}/archive")
            ->assertOk()
            ->assertJsonPath('data.can.archive', false)
            ->assertJsonPath('data.can.unarchive', true)
            ->assertJsonPath('data.lock_version', 1);

        $this->getJson('/api/companies')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/companies?include_archived=1')->assertOk()->assertJsonCount(1, 'data');
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'company', 'auditable_id' => $company->id, 'action' => 4]);
    }

    public function test_アーカイブ済みの企業を再度アーカイブすると422になる(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales, ['archived_at' => now()]);
        $this->actingAs($sales);

        $this->postJson("/api/companies/{$company->id}/archive")->assertStatus(422);
    }

    // TC-041
    public function test_アーカイブを解除すると一覧に出る(): void
    {
        $sales = $this->createUser(UserRole::Sales);
        $company = $this->createCompany($sales, ['archived_at' => now()]);
        $this->actingAs($sales);

        $this->postJson("/api/companies/{$company->id}/unarchive")
            ->assertOk()
            ->assertJsonPath('data.archived_at', null)
            ->assertJsonPath('data.lock_version', 1);
        $this->getJson('/api/companies')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_アーカイブされていない企業の解除は422になり担当外は403になる(): void
    {
        $salesA = $this->createUser(UserRole::Sales, 'a@example.com');
        $salesB = $this->createUser(UserRole::Sales, 'b@example.com');
        $company = $this->createCompany($salesA);

        $this->actingAs($salesA);
        $this->postJson("/api/companies/{$company->id}/unarchive")->assertStatus(422);

        $this->actingAs($salesB);
        $this->postJson("/api/companies/{$company->id}/unarchive")->assertForbidden();
    }

    // TC-221（API 側）
    public function test_存在しない企業は404になる(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));

        $this->getJson('/api/companies/'.str_repeat('0', 26))->assertNotFound();
    }
}
