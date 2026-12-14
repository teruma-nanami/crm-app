<?php

namespace Tests\Feature\CompanySetting;

use App\Enums\UserRole;
use App\Interfaces\Repositories\CompanySettingRepositoryInterface;
use App\Models\AuditLog;
use Database\Seeders\BaseDataSeeder;
use Tests\Feature\Auth\AuthTestCase;

class CompanySettingTest extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(BaseDataSeeder::class);
    }

    /**
     * @return array<string, mixed>
     */
    private function validInput(): array
    {
        return [
            'name' => '株式会社サンプル',
            'postal_code' => '123-4567',
            'address' => '東京都千代田区1-1-1',
            'phone' => '03-1234-5678',
            'invoice_registration_number' => 'T1234567890123',
            'bank_account' => '○○銀行 △△支店 普通 1234567',
            'lock_version' => 0,
        ];
    }

    public function test_初期状態では会社名が未設定の1行がある(): void
    {
        $this->actingAs($this->createUser(UserRole::Viewer));

        $this->getJson('/api/company-settings')
            ->assertOk()
            ->assertJsonPath('data.name', '（未設定）')
            ->assertJsonPath('data.postal_code', null)
            ->assertJsonPath('data.lock_version', 0);
    }

    public function test_シーダーを2回実行しても編集済みの内容は変わらない(): void
    {
        $this->actingAs($this->createUser());
        $this->putJson('/api/company-settings', $this->validInput())->assertOk();

        $this->seed(BaseDataSeeder::class);

        $this->assertDatabaseCount('company_settings', 1);
        $this->assertDatabaseHas('company_settings', ['id' => 1, 'name' => '株式会社サンプル']);
    }

    public function test_管理者が自社情報を保存でき再取得しても残る(): void
    {
        $this->actingAs($this->createUser());

        $this->putJson('/api/company-settings', $this->validInput())
            ->assertOk()
            ->assertJsonPath('data.name', '株式会社サンプル')
            ->assertJsonPath('data.invoice_registration_number', 'T1234567890123')
            ->assertJsonPath('data.lock_version', 1);

        $this->getJson('/api/company-settings')
            ->assertOk()
            ->assertJsonPath('data.name', '株式会社サンプル')
            ->assertJsonPath('data.bank_account', '○○銀行 △△支店 普通 1234567')
            ->assertJsonPath('data.lock_version', 1);
    }

    public function test_任意項目は空にでき_null_で保存される(): void
    {
        $this->actingAs($this->createUser());
        $this->putJson('/api/company-settings', $this->validInput())->assertOk();

        $this->putJson('/api/company-settings', [
            'name' => '株式会社サンプル',
            'postal_code' => '',
            'address' => '',
            'phone' => '',
            'invoice_registration_number' => '',
            'bank_account' => '',
            'lock_version' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('data.postal_code', null)
            ->assertJsonPath('data.invoice_registration_number', null);
    }

    public function test_全ロールが取得でき_営業と閲覧のみは更新できない(): void
    {
        foreach ([UserRole::Admin, UserRole::Sales, UserRole::Viewer] as $index => $role) {
            $this->actingAs($this->createUser($role, "user{$index}@example.com"));
            $this->getJson('/api/company-settings')->assertOk();
        }

        foreach ([UserRole::Sales, UserRole::Viewer] as $index => $role) {
            $this->actingAs($this->createUser($role, "other{$index}@example.com"));
            $this->putJson('/api/company-settings', $this->validInput())->assertForbidden();
        }

        $this->assertDatabaseHas('company_settings', ['id' => 1, 'name' => '（未設定）', 'lock_version' => 0]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_未ログインでは取得も更新もできない(): void
    {
        $this->getJson('/api/company-settings')->assertUnauthorized();
        $this->putJson('/api/company-settings', $this->validInput())->assertUnauthorized();
    }

    // TC-184
    public function test_古い版で保存すると409になり先に保存した内容を上書きしない(): void
    {
        $this->actingAs($this->createUser());

        $this->putJson('/api/company-settings', [...$this->validInput(), 'name' => '先に保存した会社'])->assertOk();

        $this->putJson('/api/company-settings', [...$this->validInput(), 'name' => '後から保存した会社'])
            ->assertStatus(409);

        $this->assertDatabaseHas('company_settings', ['id' => 1, 'name' => '先に保存した会社', 'lock_version' => 1]);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_権限がない場合は版が古くても409ではなく403になる(): void
    {
        $this->actingAs($this->createUser(UserRole::Sales));

        $this->putJson('/api/company-settings', [...$this->validInput(), 'lock_version' => 99])->assertForbidden();
    }

    public function test_会社名が空または版がなければ422になる(): void
    {
        $this->actingAs($this->createUser());

        $this->putJson('/api/company-settings', [...$this->validInput(), 'name' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');
        $this->putJson('/api/company-settings', [...$this->validInput(), 'lock_version' => null])
            ->assertStatus(422)
            ->assertJsonValidationErrors('lock_version');
    }

    public function test_操作履歴に変更前後が残る(): void
    {
        $admin = $this->createUser();
        $this->actingAs($admin);

        $this->putJson('/api/company-settings', [...$this->validInput(), 'bank_account' => null])->assertOk();

        $log = AuditLog::query()->sole();
        $this->assertSame('company_setting', $log->auditable_type);
        $this->assertSame('1', $log->auditable_id);
        $this->assertSame($admin->id, (string) $log->user_id);
        $this->assertSame('（未設定）', $log->before['name']);
        $this->assertSame('株式会社サンプル', $log->after['name']);
        $this->assertSame('T1234567890123', $log->after['invoice_registration_number']);
        $this->assertArrayNotHasKey('lock_version', $log->after);
    }

    public function test_入力検証(): void
    {
        $this->actingAs($this->createUser());

        // 会社名：必須・100文字
        $this->putJson('/api/company-settings', [...$this->validInput(), 'name' => ''])->assertJsonValidationErrors('name');
        $this->putJson('/api/company-settings', [...$this->validInput(), 'name' => str_repeat('あ', 101)])->assertJsonValidationErrors('name');

        // 郵便番号：123-4567 の形式
        foreach (['1234567', '12-34567', '123-456', '１２３-４５６７'] as $value) {
            $this->putJson('/api/company-settings', [...$this->validInput(), 'postal_code' => $value])
                ->assertJsonValidationErrors('postal_code');
        }

        // 登録番号：T + 13桁
        foreach (['T123', '1234567890123', 'T12345678901234', 't1234567890123', 'T123456789012a'] as $value) {
            $this->putJson('/api/company-settings', [...$this->validInput(), 'invoice_registration_number' => $value])
                ->assertJsonValidationErrors('invoice_registration_number');
        }

        // 文字数の上限
        $this->putJson('/api/company-settings', [...$this->validInput(), 'address' => str_repeat('あ', 256)])->assertJsonValidationErrors('address');
        $this->putJson('/api/company-settings', [...$this->validInput(), 'phone' => str_repeat('1', 21)])->assertJsonValidationErrors('phone');
        $this->putJson('/api/company-settings', [...$this->validInput(), 'bank_account' => str_repeat('あ', 501)])->assertJsonValidationErrors('bank_account');

        $this->assertDatabaseHas('company_settings', ['id' => 1, 'lock_version' => 0]);
    }

    public function test_上限ちょうどの文字数は保存できる(): void
    {
        $this->actingAs($this->createUser());

        $this->putJson('/api/company-settings', [
            'name' => str_repeat('あ', 100),
            'address' => str_repeat('あ', 255),
            'phone' => str_repeat('1', 20),
            'bank_account' => str_repeat('あ', 500),
            'lock_version' => 0,
        ])->assertOk();
    }

    public function test_帳票用のスナップショットは今の自社情報を返す(): void
    {
        $this->actingAs($this->createUser());
        $this->putJson('/api/company-settings', [...$this->validInput(), 'phone' => null])->assertOk();

        $this->assertSame([
            'name' => '株式会社サンプル',
            'postal_code' => '123-4567',
            'address' => '東京都千代田区1-1-1',
            'phone' => null,
            'invoice_registration_number' => 'T1234567890123',
            'bank_account' => '○○銀行 △△支店 普通 1234567',
        ], app(CompanySettingRepositoryInterface::class)->issuerSnapshot());
    }
}
