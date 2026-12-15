<?php

namespace App\Repositories;

use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Models\Company;
use App\Repositories\Concerns\UpdatesWithLockVersion;
use Illuminate\Pagination\LengthAwarePaginator;

class CompanyRepository implements CompanyRepositoryInterface
{
    use UpdatesWithLockVersion;

    private const PER_PAGE = 20;

    /** 並び替えに使える列（API の `sort` の値 → 列名） */
    private const SORTABLE_COLUMNS = [
        'name' => 'name',
        'status' => 'status',
        'updated_at' => 'updated_at',
    ];

    public function lockById(string $id): Company
    {
        return Company::query()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $attributes): Company
    {
        return Company::query()->create($attributes)->refresh()->load('owner');
    }

    public function delete(Company $company): void
    {
        $company->delete();
    }

    public function existsByName(string $name, ?string $excludeId = null): bool
    {
        return Company::query()
            ->where('name', $name)
            ->when($excludeId !== null, fn ($query) => $query->whereKeyNot($excludeId))
            ->exists();
    }

    public function referenceCounts(Company $company): array
    {
        // 見積などの表がまだないため、担当者・商談・活動メモだけを数える（後続の Issue が表を作るたびに追加する）
        return [
            'contacts' => $company->contacts()->count(),
            'deals' => $company->deals()->count(),
            'activities' => $company->activities()->count(),
        ];
    }

    public function withOwner(Company $company): Company
    {
        return $company->load('owner')->loadCount(['contacts', 'deals', 'activities', 'quotes']);
    }

    public function customerSnapshot(string $companyId): array
    {
        $company = Company::query()->findOrFail($companyId);

        return [
            'customer_name' => $company->name,
            'customer_postal_code' => $company->postal_code,
            'customer_address' => $company->address,
        ];
    }

    public function paginate(array $filters, ?string $sort): LengthAwarePaginator
    {
        $query = Company::query()->with('owner');

        if (! ($filters['include_archived'] ?? false)) {
            $query->notArchived();
        }
        if (isset($filters['q'])) {
            $keyword = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $keyword)->orWhere('phone', 'like', $keyword));
        }
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['industry'])) {
            $query->where('industry', 'like', '%'.addcslashes($filters['industry'], '\\%_').'%');
        }
        if (isset($filters['owner_id'])) {
            $query->where('owner_id', $filters['owner_id']);
        }
        if (isset($filters['department_id'])) {
            $query->whereHas('owner', fn ($q) => $q->where('department_id', $filters['department_id']));
        }

        if (isset(self::SORTABLE_COLUMNS[ltrim((string) $sort, '-')])) {
            $direction = str_starts_with((string) $sort, '-') ? 'desc' : 'asc';
            $query->orderBy(self::SORTABLE_COLUMNS[ltrim((string) $sort, '-')], $direction);
        } else {
            $query->orderByDesc('updated_at');
        }

        return $query->orderBy('id')->paginate(self::PER_PAGE);
    }
}
