<?php

namespace App\Http\Controllers\Department;

use App\Http\Controllers\Controller;
use App\Http\Requests\Department\IndexDepartmentRequest;
use App\Http\Requests\Department\StoreDepartmentRequest;
use App\Http\Requests\Department\UpdateDepartmentRequest;
use App\Http\Resources\Department\IndexDepartmentResource;
use App\Http\Resources\Department\ShowDepartmentResource;
use App\Interfaces\Repositories\DepartmentRepositoryInterface;
use App\Models\Department;
use App\UseCases\Department\CreateDepartmentAction;
use App\UseCases\Department\DeleteDepartmentAction;
use App\UseCases\Department\UpdateDepartmentAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DepartmentController extends Controller
{
    public function index(IndexDepartmentRequest $request, DepartmentRepositoryInterface $departments): AnonymousResourceCollection
    {
        return IndexDepartmentResource::collection($departments->paginate());
    }

    public function store(StoreDepartmentRequest $request, CreateDepartmentAction $action): JsonResponse
    {
        return (new ShowDepartmentResource($action($request->name())))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateDepartmentRequest $request, Department $department, UpdateDepartmentAction $action): ShowDepartmentResource
    {
        return new ShowDepartmentResource($action($department->id, $request->lockVersion(), $request->name()));
    }

    public function destroy(Department $department, DeleteDepartmentAction $action): Response
    {
        $action($department->id);

        return response()->noContent();
    }
}
