<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Http\Requests\Company\DuplicateCompanyRequest;
use App\Http\Requests\Company\IndexCompanyRequest;
use App\Http\Requests\Company\StoreCompanyRequest;
use App\Http\Requests\Company\UpdateCompanyRequest;
use App\Http\Resources\Company\IndexCompanyResource;
use App\Http\Resources\Company\ShowCompanyResource;
use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Models\Company;
use App\UseCases\Company\ArchiveCompanyAction;
use App\UseCases\Company\CreateCompanyAction;
use App\UseCases\Company\DeleteCompanyAction;
use App\UseCases\Company\UnarchiveCompanyAction;
use App\UseCases\Company\UpdateCompanyAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CompanyController extends Controller
{
    public function index(IndexCompanyRequest $request, CompanyRepositoryInterface $companies): AnonymousResourceCollection
    {
        return IndexCompanyResource::collection($companies->paginate($request->filters(), $request->sort()));
    }

    public function duplicates(DuplicateCompanyRequest $request, CompanyRepositoryInterface $companies): JsonResponse
    {
        return response()->json([
            'data' => ['exists' => $companies->existsByName($request->name(), $request->excludeId())],
        ]);
    }

    public function store(StoreCompanyRequest $request, CreateCompanyAction $action): JsonResponse
    {
        $result = $action($request->payload());

        return (new ShowCompanyResource($result['company']))
            ->additional(['meta' => ['duplicate_name' => $result['duplicate_name']]])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Company $company, CompanyRepositoryInterface $companies): ShowCompanyResource
    {
        return new ShowCompanyResource($companies->withOwner($company));
    }

    public function update(UpdateCompanyRequest $request, Company $company, UpdateCompanyAction $action): ShowCompanyResource
    {
        return new ShowCompanyResource($action($company->id, $request->lockVersion(), $request->payload()));
    }

    public function archive(Company $company, ArchiveCompanyAction $action): ShowCompanyResource
    {
        return new ShowCompanyResource($action($company->id));
    }

    public function unarchive(Company $company, UnarchiveCompanyAction $action): ShowCompanyResource
    {
        return new ShowCompanyResource($action($company->id));
    }

    public function destroy(Company $company, DeleteCompanyAction $action): Response
    {
        $action($company->id);

        return response()->noContent();
    }
}
