<?php

namespace Tests\Feature\Quote;

use App\Enums\CompanyStatus;
use App\Enums\DealStage;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Deal;
use App\Models\User;
use Tests\Feature\ConcurrentTestCase;

class QuoteConcurrencyTest extends ConcurrentTestCase
{
    // TC-095・TC-201（見積の同時作成）
    public function test_2つの見積を同時に作っても番号が重複しない(): void
    {
        $year = now()->year;
        $callers = [];
        foreach (['a@example.com', 'b@example.com'] as $email) {
            $sales = User::factory()->create(['email' => $email, 'role' => UserRole::Sales]);
            $company = Company::query()->create(['name' => "{$email}社", 'status' => CompanyStatus::Prospect, 'owner_id' => $sales->id]);
            $deal = Deal::query()->create([
                'company_id' => $company->id, 'owner_id' => $sales->id, 'name' => '商談', 'amount' => 0, 'stage' => DealStage::Proposal,
            ]);
            $callers[] = [
                'method' => 'POST',
                'uri' => '/api/quotes',
                'actor' => $sales->id,
                'body' => [
                    'deal_id' => $deal->id,
                    'subject' => '同時作成',
                    'issue_date' => now()->toDateString(),
                    'items' => [['name' => '作業費', 'quantity' => 1, 'unit_price' => 1000]],
                ],
            ];
        }

        $responses = $this->callConcurrently($callers);

        $this->assertSame([201, 201], array_column($responses, 'status'));
        $numbers = array_map(fn (array $response): string => $response['body']['data']['number'], $responses);
        sort($numbers);
        $this->assertSame(["Q-{$year}-0001", "Q-{$year}-0002"], $numbers);
    }
}
