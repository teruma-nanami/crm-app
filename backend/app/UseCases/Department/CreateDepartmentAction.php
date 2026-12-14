<?php

namespace App\UseCases\Department;

use App\Interfaces\Repositories\DepartmentRepositoryInterface;
use App\Models\Department;
use App\UseCases\Shared\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateDepartmentAction
{
    public function __construct(
        private readonly DepartmentRepositoryInterface $departments,
        private readonly AuditTrail $audit,
    ) {}

    public function __invoke(string $name): Department
    {
        Gate::authorize('create', Department::class);

        return DB::transaction(function () use ($name): Department {
            $department = $this->departments->create(['name' => $name]);
            $this->audit->created($department);

            return $department;
        });
    }
}
