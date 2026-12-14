<?php

namespace App\UseCases\Activity;

use App\Interfaces\Repositories\ActivityRepositoryInterface;
use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Models\Activity;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\RelationGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateActivityAction
{
    public function __construct(
        private readonly ActivityRepositoryInterface $activities,
        private readonly CompanyRepositoryInterface $companies,
        private readonly RelationGuard $guard,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 企業の行をロックしてから、アーカイブされていないこと・担当者・商談が同じ企業のものであることを確かめて作る。
     * 記録した人は、リクエストではなく認証ユーザーから決める。
     *
     * @param  array<string, mixed>  $attributes  `company_id`・`contact_id`・`deal_id`・`type`・`occurred_at`・`content`
     */
    public function __invoke(array $attributes): Activity
    {
        Gate::authorize('create', Activity::class);

        return DB::transaction(function () use ($attributes): Activity {
            $company = $this->companies->lockById((string) $attributes['company_id']);
            $contactId = $attributes['contact_id'] ?? null;
            $dealId = $attributes['deal_id'] ?? null;

            $this->guard->assertNotArchived($company, $contactId, $dealId);
            $this->guard->assertSameCompany($company->id, $contactId, $dealId);

            $activity = $this->activities->create([...$attributes, 'user_id' => (string) Auth::id()]);
            $this->audit->created($activity);

            return $this->activities->withRelations($activity);
        });
    }
}
