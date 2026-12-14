<?php

namespace App\Repositories;

use App\Enums\UserRole;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\Repositories\Concerns\UpdatesWithLockVersion;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class UserRepository implements UserRepositoryInterface
{
    use UpdatesWithLockVersion;

    private const PER_PAGE = 20;

    /** 並び替えに使える列（API の `sort` の値 → 列名） */
    private const SORTABLE_COLUMNS = [
        'name' => 'name',
        'email' => 'email',
        'role' => 'role',
        'is_active' => 'is_active',
    ];

    public function lockById(string $id): User
    {
        return User::query()->lockForUpdate()->findOrFail($id);
    }

    public function lockActiveAdmins(): Collection
    {
        return User::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function activeAdminAndSalesIds(): array
    {
        return User::query()
            ->whereIn('role', [UserRole::Admin, UserRole::Sales])
            ->where('is_active', true)
            ->orderBy('id')
            ->pluck('id')
            ->all();
    }

    public function updatePassword(User $user, string $password): User
    {
        $user->password = $password;
        $user->save();

        return $user;
    }

    public function create(array $attributes): User
    {
        return User::query()->create($attributes)->refresh();
    }

    public function paginate(array $filters, ?string $sort): LengthAwarePaginator
    {
        $query = User::query()->with('department');

        if (isset($filters['q'])) {
            $keyword = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $keyword)->orWhere('email', 'like', $keyword));
        }
        if (isset($filters['department_id'])) {
            $query->where('department_id', $filters['department_id']);
        }
        if (isset($filters['role'])) {
            $query->where('role', $filters['role']);
        }
        if (isset($filters['is_active'])) {
            $query->where('is_active', $filters['is_active']);
        }

        $direction = str_starts_with((string) $sort, '-') ? 'desc' : 'asc';
        $column = self::SORTABLE_COLUMNS[ltrim((string) $sort, '-')] ?? 'name';

        return $query
            ->orderBy($column, $direction)
            ->orderBy('id')
            ->paginate(self::PER_PAGE);
    }
}
