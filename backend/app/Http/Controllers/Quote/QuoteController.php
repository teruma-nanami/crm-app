<?php

namespace App\Http\Controllers\Quote;

use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Quote\IndexQuoteRequest;
use App\Http\Requests\Quote\StoreQuoteRequest;
use App\Http\Requests\Quote\SubmitQuoteRequest;
use App\Http\Requests\Quote\UpdateQuoteRequest;
use App\Http\Resources\Quote\IndexQuoteResource;
use App\Http\Resources\Quote\ShowQuoteResource;
use App\Interfaces\Repositories\QuoteRepositoryInterface;
use App\Interfaces\Services\PdfRendererInterface;
use App\Models\Company;
use App\Models\Quote;
use App\UseCases\Quote\CreateQuoteAction;
use App\UseCases\Quote\DeleteDraftQuoteAction;
use App\UseCases\Quote\ReviseQuoteAction;
use App\UseCases\Quote\SubmitQuoteAction;
use App\UseCases\Quote\UpdateDraftQuoteAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class QuoteController extends Controller
{
    public function index(IndexQuoteRequest $request, QuoteRepositoryInterface $quotes): AnonymousResourceCollection
    {
        return IndexQuoteResource::collection($quotes->paginate($request->filters(), $request->sort()));
    }

    /**
     * 企業詳細の「見積」タブ。
     */
    public function indexByCompany(
        IndexQuoteRequest $request,
        Company $company,
        QuoteRepositoryInterface $quotes,
    ): AnonymousResourceCollection {
        return IndexQuoteResource::collection(
            $quotes->paginate([...$request->filters(), 'company_id' => $company->id], $request->sort()),
        );
    }

    public function store(StoreQuoteRequest $request, CreateQuoteAction $action): JsonResponse
    {
        return (new ShowQuoteResource($action($request->dealId(), $request->payload())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Quote $quote, QuoteRepositoryInterface $quotes): ShowQuoteResource
    {
        return new ShowQuoteResource($quotes->detailById($quote->id));
    }

    public function update(UpdateQuoteRequest $request, Quote $quote, UpdateDraftQuoteAction $action): ShowQuoteResource
    {
        return new ShowQuoteResource($action($quote->id, $request->lockVersion(), $request->payload()));
    }

    public function destroy(Quote $quote, DeleteDraftQuoteAction $action): Response
    {
        $action($quote->id);

        return response()->noContent();
    }

    public function submit(SubmitQuoteRequest $request, Quote $quote, SubmitQuoteAction $action): ShowQuoteResource
    {
        return new ShowQuoteResource($action($quote->id, $request->lockVersion()));
    }

    public function revise(Quote $quote, ReviseQuoteAction $action): JsonResponse
    {
        return (new ShowQuoteResource($action($quote->id)))->response()->setStatusCode(201);
    }

    /**
     * 見積書の PDF。帳票に保存した値だけで作り、下書きには「下書き」の透かしを入れる。
     */
    public function pdf(Quote $quote, QuoteRepositoryInterface $quotes, PdfRendererInterface $pdf): Response
    {
        Gate::authorize('pdf', $quote);

        $content = $pdf->render(
            'pdf.quote',
            ['quote' => $quotes->detailById($quote->id)],
            $quote->status === QuoteStatus::Draft ? '下書き' : null,
        );

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$quote->number.'.pdf"',
        ]);
    }
}
