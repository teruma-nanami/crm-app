<?php

namespace App\Repositories;

use App\Interfaces\Repositories\ActivityRepositoryInterface;
use App\Models\Activity;
use App\Repositories\Concerns\UpdatesWithLockVersion;
use Illuminate\Pagination\LengthAwarePaginator;

class ActivityRepository implements ActivityRepositoryInterface
{
    use UpdatesWithLockVersion;

    private const PER_PAGE = 20;

    public function lockById(int $id): Activity
    {
        return Activity::query()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $attributes): Activity
    {
        return Activity::query()->create($attributes)->refresh();
    }

    public function delete(Activity $activity): void
    {
        $activity->delete();
    }

    public function withRelations(Activity $activity): Activity
    {
        return $activity->load(['user', 'contact', 'deal']);
    }

    public function paginateByCompany(string $companyId): LengthAwarePaginator
    {
        return Activity::query()
            ->with(['user', 'contact', 'deal'])
            ->where('company_id', $companyId)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }
}
