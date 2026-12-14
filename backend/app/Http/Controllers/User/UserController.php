<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\IndexUserRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\User\IndexUserResource;
use App\Http\Resources\User\ShowUserResource;
use App\Interfaces\Repositories\UserRepositoryInterface;
use App\Models\User;
use App\UseCases\User\CreateUserAction;
use App\UseCases\User\UpdateUserAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(IndexUserRequest $request, UserRepositoryInterface $users): AnonymousResourceCollection
    {
        return IndexUserResource::collection($users->paginate($request->filters(), $request->sort()));
    }

    public function store(StoreUserRequest $request, CreateUserAction $action): JsonResponse
    {
        return (new ShowUserResource($action($request->payload())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(User $user): ShowUserResource
    {
        Gate::authorize('view', $user);

        return new ShowUserResource($user->load('department'));
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUserAction $action): ShowUserResource
    {
        return new ShowUserResource($action($user->id, $request->lockVersion(), $request->payload()));
    }
}
