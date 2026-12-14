<?php

namespace App\UseCases\Department;

use App\Interfaces\Repositories\DepartmentRepositoryInterface;
use App\Models\Department;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateDepartmentAction
{
    public function __construct(
        private readonly DepartmentRepositoryInterface $departments,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 版（409）（R1-006）。
     */
    public function __invoke(string $id, int $expectedVersion, string $name): Department
    {
        return DB::transaction(function () use ($id, $expectedVersion, $name): Department {
            $department = $this->departments->lockById($id);

            Gate::authorize('update', $department);

            if ($department->lock_version !== $expectedVersion) {
                throw new ConflictException;
            }

            $before = $this->audit->snapshot($department);
            $updated = $this->departments->updateWithLockVersion($department, $expectedVersion, ['name' => $name]);
            $this->audit->updated($updated, $before);

            return $updated;
        });
    }
}
