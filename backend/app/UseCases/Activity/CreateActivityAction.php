<?php

namespace App\UseCases\Activity;

use App\Interfaces\Repositories\ActivityRepositoryInterface;
use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Interfaces\Repositories\DealRepositoryInterface;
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
        private readonly DealRepositoryInterface $deals,
        private readonly RelationGuard $guard,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 商談（指定したとき）→ 企業の順に行をロックしてから、アーカイブされていないこと・担当者・商談が同じ企業のものであることを確かめて作る。
     * 記録した人は、リクエストではなく認証ユーザーから決める。
     *
     * @param  array<string, mixed>  $attributes  `company_id`・`contact_id`・`deal_id`・`type`・`occurred_at`・`content`
     */
    public function __invoke(array $attributes): Activity
    {
        Gate::authorize('create', Activity::class);

        return DB::transaction(function () use ($attributes): Activity {
            $dealId = $attributes['deal_id'] ?? null;
            // ロックの順番は 商談 → 企業 → 担当者（商談の更新と逆順にならないようにする）
            if ($dealId !== null) {
                $this->deals->lockById($dealId);
            }
            $company = $this->companies->lockById((string) $attributes['company_id']);
            $contactId = $attributes['contact_id'] ?? null;

            $this->guard->assertNotArchived($company, $contactId, $dealId);
            $this->guard->assertSameCompany($company->id, $contactId, $dealId);

            $activity = $this->activities->create([...$attributes, 'user_id' => (string) Auth::id()]);
            $this->audit->created($activity);

            return $this->activities->withRelations($activity);
        });
    }
}
