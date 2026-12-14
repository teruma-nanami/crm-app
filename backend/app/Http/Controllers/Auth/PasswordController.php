<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Resources\Auth\ShowMeResource;
use App\UseCases\Auth\ChangePasswordAction;

class PasswordController extends Controller
{
    public function __invoke(ChangePasswordRequest $request, ChangePasswordAction $action): ShowMeResource
    {
        $user = $action(
            $request->user(),
            (string) $request->validated('current_password'),
            (string) $request->validated('password'),
        );

        return new ShowMeResource($user);
    }
}
