<?php

namespace Tests\Feature\Quote;

use App\Enums\ActivityType;
use App\Enums\CompanyStatus;
use App\Enums\DocumentType;
use App\Interfaces\Repositories\DocumentSequenceRepositoryInterface;
use App\Models\Activity;
use App\Models\Company;
use Tests\Feature\Auth\AuthTestCase;

class DocumentSequenceTest extends AuthTestCase
{
    // TC-094・TC-201（採番の部分）
    public function test_別の表へ先に挿入した同じ接続でも_その年の最初は1になる(): void
    {
        $user = $this->createUser();
        $company = Company::query()->create([
            'name' => '社', 'status' => CompanyStatus::Prospect, 'owner_id' => $user->id,
        ]);
        // AUTO_INCREMENT（bigint）の表へ挿入して、LAST_INSERT_ID を 1 以外にしておく
        foreach (range(1, 3) as $i) {
            Activity::query()->create([
                'company_id' => $company->id, 'user_id' => $user->id, 'type' => ActivityType::Phone,
                'occurred_at' => now(), 'content' => "メモ{$i}",
            ]);
        }

        $sequences = app(DocumentSequenceRepositoryInterface::class);

        $this->assertSame(1, $sequences->next(DocumentType::Quote, 2026));
        $this->assertSame(2, $sequences->next(DocumentType::Quote, 2026));
        $this->assertSame(1, $sequences->next(DocumentType::Quote, 2027));
        $this->assertSame(1, $sequences->next(DocumentType::Invoice, 2026));
        $this->assertSame('Q-2026-0002', DocumentType::Quote->formatNumber(2026, 2));
        $this->assertSame('Q-2026-10000', DocumentType::Quote->formatNumber(2026, 10000));
    }
}
