<?php

namespace App\UseCases\Deal;

use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Models\Deal;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\RelationGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateDealAction
{
    public function __construct(
        private readonly DealRepositoryInterface $deals,
        private readonly CompanyRepositoryInterface $companies,
        private readonly RelationGuard $guard,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 企業の行をロックしてから、アーカイブされていないこと・担当者が同じ企業のものであることを確かめて作る。
     * 担当営業を指定しなければ、認証ユーザーにする。
     *
     * @param  array<string, mixed>  $attributes  `company_id`・`contact_id`・`owner_id`（任意）・`name`・`amount`・`expected_close_date`・`stage`
     */
    public function __invoke(array $attributes): Deal
    {
        Gate::authorize('create', Deal::class);

        return DB::transaction(function () use ($attributes): Deal {
            $company = $this->companies->lockById((string) $attributes['company_id']);
            $contactId = $attributes['contact_id'] ?? null;

            $this->guard->assertNotArchived($company, $contactId);
            $this->guard->assertSameCompany($company->id, $contactId);

            $deal = $this->deals->create([
                ...$attributes,
                'owner_id' => $attributes['owner_id'] ?? (string) Auth::id(),
            ]);
            $this->audit->created($deal);

            return $deal;
        });
    }
}
