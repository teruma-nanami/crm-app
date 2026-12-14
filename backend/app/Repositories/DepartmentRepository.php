<?php

namespace App\Repositories;

use App\Interfaces\Repositories\DepartmentRepositoryInterface;
use App\Models\Department;
use App\Repositories\Concerns\UpdatesWithLockVersion;
use Illuminate\Pagination\LengthAwarePaginator;

class DepartmentRepository implements DepartmentRepositoryInterface
{
    use UpdatesWithLockVersion;

    private const PER_PAGE = 20;

    public function lockById(string $id): Department
    {
        return Department::query()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $attributes): Department
    {
        return Department::query()->create($attributes)->refresh();
    }

    public function delete(Department $department): void
    {
        $department->delete();
    }

    public function referenceCounts(Department $department): array
    {
        return [
            'users' => $department->users()->count(),
        ];
    }

    public function paginate(): LengthAwarePaginator
    {
        return Department::query()
            ->withCount('users')
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);
    }
}
