<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\Auth\ShowMeResource;
use App\UseCases\Auth\LoginAction;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request, LoginAction $action): ShowMeResource
    {
        $user = $action(
            (string) $request->validated('email'),
            (string) $request->validated('password'),
            (string) $request->ip(),
        );

        return new ShowMeResource($user);
    }
}
