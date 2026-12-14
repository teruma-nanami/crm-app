<?php

namespace App\Http\Controllers\Activity;

use App\Http\Controllers\Controller;
use App\Http\Requests\Activity\IndexActivityRequest;
use App\Http\Requests\Activity\StoreActivityRequest;
use App\Http\Requests\Activity\UpdateActivityRequest;
use App\Http\Resources\Activity\IndexActivityResource;
use App\Interfaces\Repositories\ActivityRepositoryInterface;
use App\Models\Activity;
use App\Models\Company;
use App\UseCases\Activity\CreateActivityAction;
use App\UseCases\Activity\DeleteActivityAction;
use App\UseCases\Activity\UpdateActivityAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ActivityController extends Controller
{
    /**
     * 企業詳細の「活動メモ」タブ。日時の新しい順。
     */
    public function indexByCompany(
        IndexActivityRequest $request,
        Company $company,
        ActivityRepositoryInterface $activities,
    ): AnonymousResourceCollection {
        return IndexActivityResource::collection($activities->paginateByCompany($company->id));
    }

    public function store(StoreActivityRequest $request, CreateActivityAction $action): JsonResponse
    {
        return (new IndexActivityResource($action($request->payload())))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateActivityRequest $request, Activity $activity, UpdateActivityAction $action): IndexActivityResource
    {
        return new IndexActivityResource($action($activity->id, $request->lockVersion(), $request->payload()));
    }

    public function destroy(Activity $activity, DeleteActivityAction $action): Response
    {
        $action($activity->id);

        return response()->noContent();
    }
}
