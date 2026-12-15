<?php

namespace Tests\Feature\Quote;

use App\Enums\CompanyStatus;
use App\Enums\DealStage;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Deal;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\BaseDataSeeder;
use Tests\Feature\Auth\AuthTestCase;

/**
 * 見積のテストの共通処理（自社情報の固定行を入れ、企業・商談・商品を作る）。
 */
abstract class QuoteTestCase extends AuthTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(BaseDataSeeder::class);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createCompany(User $owner, array $attributes = []): Company
    {
        return Company::query()->create([
            'name' => '株式会社テスト',
            'postal_code' => '100-0001',
            'address' => '東京都A',
            'status' => CompanyStatus::Prospect,
            'owner_id' => $owner->id,
            ...$attributes,
        ])->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createDeal(Company $company, User $owner, array $attributes = []): Deal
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
    protected function createProduct(array $attributes = []): Product
    {
        return Product::query()->create([
            'code' => 'P-001',
            'name' => '商品A',
            'unit_price' => 1000,
            ...$attributes,
        ])->refresh();
    }

    /**
     * 営業と、その営業の商談（提案）を作る。
     *
     * @return array{User, Deal}
     */
    protected function salesWithDeal(string $email = 'sales@example.com'): array
    {
        $sales = $this->createUser(UserRole::Sales, $email);
        $deal = $this->createDeal($this->createCompany($sales), $sales);

        return [$sales, $deal];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function quotePayload(Deal $deal, array $items, array $attributes = []): array
    {
        return [
            'deal_id' => $deal->id,
            'subject' => 'システム導入のお見積り',
            'issue_date' => '2026-12-15',
            'items' => $items,
            ...$attributes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function freeItem(int $quantity = 1, int $unitPrice = 1000, string $name = '作業費'): array
    {
        return ['name' => $name, 'quantity' => $quantity, 'unit_price' => $unitPrice];
    }

    /**
     * 下書きの見積を作り、その ID を返す。
     *
     * @param  list<array<string, mixed>>|null  $items
     */
    protected function createQuoteVia(Deal $deal, ?array $items = null): string
    {
        return (string) $this->postJson('/api/quotes', $this->quotePayload($deal, $items ?? [$this->freeItem()]))
            ->assertCreated()
            ->json('data.id');
    }
}
