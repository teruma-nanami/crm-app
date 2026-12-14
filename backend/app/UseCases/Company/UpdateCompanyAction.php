<?php

namespace App\UseCases\Company;

use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Models\Company;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateCompanyAction
{
    public function __construct(
        private readonly CompanyRepositoryInterface $companies,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 版（409）（R1-006）。
     * 担当営業を変えるときは、`changeOwner` の権限も必要。
     *
     * @param  array<string, mixed>  $attributes  `owner_id` を省略したときは担当営業を変えない
     */
    public function __invoke(string $id, int $expectedVersion, array $attributes): Company
    {
        return DB::transaction(function () use ($id, $expectedVersion, $attributes): Company {
            $company = $this->companies->lockById($id);

            Gate::authorize('update', $company);
            if (isset($attributes['owner_id']) && $attributes['owner_id'] !== $company->owner_id) {
                Gate::authorize('changeOwner', $company);
            }

            if ($company->lock_version !== $expectedVersion) {
                throw new ConflictException;
            }

            $before = $this->audit->snapshot($company);
            $updated = $this->companies->updateWithLockVersion($company, $expectedVersion, $attributes);
            $this->audit->updated($updated, $before);

            return $this->companies->withOwner($updated);
        });
    }
}
