<?php

namespace App\UseCases\Auth;

use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;

class ChangePasswordAction
{
    public function __construct(private readonly UserRepositoryInterface $users) {}

    public function __invoke(User $user, string $password): User
    {
        return $this->users->updatePassword($user, $password);
    }
}
