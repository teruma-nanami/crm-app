<?php

namespace App\UseCases\Company;

use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Models\Company;
use App\UseCases\Shared\AuditTrail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateCompanyAction
{
    public function __construct(
        private readonly CompanyRepositoryInterface $companies,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 同じ会社名があっても作る。あったかどうかは呼び出し元へ知らせる（`meta.duplicate_name`）。
     *
     * @param  array<string, mixed>  $attributes  `owner_id` を省略したときは自分が担当営業になる
     * @return array{company: Company, duplicate_name: bool}
     */
    public function __invoke(array $attributes): array
    {
        Gate::authorize('create', Company::class);

        $attributes['owner_id'] ??= (string) Auth::id();

        return DB::transaction(function () use ($attributes): array {
            $duplicate = $this->companies->existsByName($attributes['name']);
            $company = $this->companies->create($attributes);
            $this->audit->created($company);

            return ['company' => $company, 'duplicate_name' => $duplicate];
        });
    }
}
