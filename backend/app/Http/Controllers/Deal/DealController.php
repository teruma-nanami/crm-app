<?php

namespace App\Http\Controllers\Deal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Deal\ChangeDealStageRequest;
use App\Http\Requests\Deal\IndexDealRequest;
use App\Http\Requests\Deal\LoseDealRequest;
use App\Http\Requests\Deal\ReopenDealRequest;
use App\Http\Requests\Deal\StoreDealRequest;
use App\Http\Requests\Deal\UpdateDealRequest;
use App\Http\Resources\Deal\BoardColumnResource;
use App\Http\Resources\Deal\IndexDealResource;
use App\Http\Resources\Deal\ShowDealResource;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Models\Company;
use App\Models\Deal;
use App\UseCases\Deal\ArchiveDealAction;
use App\UseCases\Deal\ChangeDealStageAction;
use App\UseCases\Deal\CreateDealAction;
use App\UseCases\Deal\DeleteDealAction;
use App\UseCases\Deal\LoseDealAction;
use App\UseCases\Deal\ReopenDealAction;
use App\UseCases\Deal\UnarchiveDealAction;
use App\UseCases\Deal\UpdateDealAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class DealController extends Controller
{
    public function index(IndexDealRequest $request, DealRepositoryInterface $deals): AnonymousResourceCollection
    {
        return IndexDealResource::collection($deals->paginate($request->filters(), $request->sort()));
    }

    public function board(IndexDealRequest $request, DealRepositoryInterface $deals): AnonymousResourceCollection
    {
        return BoardColumnResource::collection($deals->board($request->filters()));
    }

    /**
     * 企業詳細の「商談」タブ。
     */
    public function indexByCompany(
        IndexDealRequest $request,
        Company $company,
        DealRepositoryInterface $deals,
    ): AnonymousResourceCollection {
        return IndexDealResource::collection($deals->paginateByCompany($company->id));
    }

    public function store(StoreDealRequest $request, CreateDealAction $action): JsonResponse
    {
        return (new ShowDealResource($action($request->payload())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Deal $deal, DealRepositoryInterface $deals): ShowDealResource
    {
        return new ShowDealResource($deals->withDetail($deal));
    }

    public function update(UpdateDealRequest $request, Deal $deal, UpdateDealAction $action): ShowDealResource
    {
        return new ShowDealResource($action($deal->id, $request->lockVersion(), $request->payload()));
    }

    public function changeStage(ChangeDealStageRequest $request, Deal $deal, ChangeDealStageAction $action): ShowDealResource
    {
        return new ShowDealResource($action($deal->id, $request->lockVersion(), $request->stage()));
    }

    public function lose(LoseDealRequest $request, Deal $deal, LoseDealAction $action): ShowDealResource
    {
        return new ShowDealResource($action($deal->id, $request->reason(), $request->note()));
    }

    public function reopen(ReopenDealRequest $request, Deal $deal, ReopenDealAction $action): ShowDealResource
    {
        return new ShowDealResource($action($deal->id, $request->stage()));
    }

    public function archive(Deal $deal, ArchiveDealAction $action): ShowDealResource
    {
        return new ShowDealResource($action($deal->id));
    }

    public function unarchive(Deal $deal, UnarchiveDealAction $action): ShowDealResource
    {
        return new ShowDealResource($action($deal->id));
    }

    public function destroy(Deal $deal, DeleteDealAction $action): Response
    {
        $action($deal->id);

        return response()->noContent();
    }
}
