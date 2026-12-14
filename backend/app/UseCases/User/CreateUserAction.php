<?php

namespace App\UseCases\User;

use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\UseCases\Shared\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateUserAction
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes  name・email・password・role・department_id
     */
    public function __invoke(array $attributes): User
    {
        Gate::authorize('create', User::class);

        return DB::transaction(function () use ($attributes): User {
            $user = $this->users->create($attributes);
            $this->audit->created($user);

            return $user;
        });
    }
}
