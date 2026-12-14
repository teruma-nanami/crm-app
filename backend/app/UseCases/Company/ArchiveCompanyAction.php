<?php

namespace App\UseCases\Company;

use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Models\Company;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ArchiveCompanyAction
{
    public function __construct(
        private readonly CompanyRepositoryInterface $companies,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 状態（422）。版つきの操作ではないため、
     * 取り直した最新の版で更新し、`lock_version` を1進める。
     */
    public function __invoke(string $id): Company
    {
        return DB::transaction(function () use ($id): Company {
            $company = $this->companies->lockById($id);

            Gate::authorize('archive', $company);

            if ($company->isArchived()) {
                throw new BusinessRuleException('すでにアーカイブされています');
            }

            $before = $this->audit->snapshot($company);
            $updated = $this->companies->updateWithLockVersion($company, $company->lock_version, ['archived_at' => now()]);
            $this->audit->stateChanged($updated, $before);

            return $this->companies->withOwner($updated);
        });
    }
}
