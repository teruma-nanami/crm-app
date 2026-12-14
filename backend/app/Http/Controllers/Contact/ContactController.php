<?php

namespace App\Http\Controllers\Contact;

use App\Http\Controllers\Controller;
use App\Http\Requests\Contact\IndexContactRequest;
use App\Http\Requests\Contact\StoreContactRequest;
use App\Http\Requests\Contact\UpdateContactRequest;
use App\Http\Resources\Contact\IndexContactResource;
use App\Http\Resources\Contact\ShowContactResource;
use App\Interfaces\Repositories\ContactRepositoryInterface;
use App\Models\Company;
use App\Models\Contact;
use App\UseCases\Contact\ArchiveContactAction;
use App\UseCases\Contact\CreateContactAction;
use App\UseCases\Contact\DeleteContactAction;
use App\UseCases\Contact\UnarchiveContactAction;
use App\UseCases\Contact\UpdateContactAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ContactController extends Controller
{
    public function index(IndexContactRequest $request, ContactRepositoryInterface $contacts): AnonymousResourceCollection
    {
        return IndexContactResource::collection($contacts->paginate($request->filters()));
    }

    /**
     * 企業詳細の「担当者」タブ。
     */
    public function indexByCompany(
        IndexContactRequest $request,
        Company $company,
        ContactRepositoryInterface $contacts,
    ): AnonymousResourceCollection {
        return IndexContactResource::collection(
            $contacts->paginate([...$request->filters(), 'company_id' => $company->id]),
        );
    }

    public function store(StoreContactRequest $request, CreateContactAction $action): JsonResponse
    {
        return (new ShowContactResource($action($request->payload())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Contact $contact, ContactRepositoryInterface $contacts): ShowContactResource
    {
        return new ShowContactResource($contacts->withDetail($contact));
    }

    public function update(UpdateContactRequest $request, Contact $contact, UpdateContactAction $action): ShowContactResource
    {
        return new ShowContactResource($action($contact->id, $request->lockVersion(), $request->payload()));
    }

    public function archive(Contact $contact, ArchiveContactAction $action): ShowContactResource
    {
        return new ShowContactResource($action($contact->id));
    }

    public function unarchive(Contact $contact, UnarchiveContactAction $action): ShowContactResource
    {
        return new ShowContactResource($action($contact->id));
    }

    public function destroy(Contact $contact, DeleteContactAction $action): Response
    {
        $action($contact->id);

        return response()->noContent();
    }
}
