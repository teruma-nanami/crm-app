<?php

namespace App\Http\Controllers\Order;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\IndexOrderRequest;
use App\Http\Resources\Order\IndexOrderResource;
use App\Http\Resources\Order\ShowOrderResource;
use App\Interfaces\Repositories\OrderRepositoryInterface;
use App\Models\Company;
use App\Models\Order;
use App\Models\Quote;
use App\UseCases\Order\CancelOrderAction;
use App\UseCases\Order\CreateOrderFromQuoteAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OrderController extends Controller
{
    public function index(IndexOrderRequest $request, OrderRepositoryInterface $orders): AnonymousResourceCollection
    {
        return IndexOrderResource::collection($orders->paginate($request->filters(), $request->sort()));
    }

    /**
     * 企業詳細の「受注」タブ。
     */
    public function indexByCompany(
        IndexOrderRequest $request,
        Company $company,
        OrderRepositoryInterface $orders,
    ): AnonymousResourceCollection {
        return IndexOrderResource::collection(
            $orders->paginate([...$request->filters(), 'company_id' => $company->id], $request->sort()),
        );
    }

    public function show(Order $order, OrderRepositoryInterface $orders): ShowOrderResource
    {
        return new ShowOrderResource($orders->detailById($order->id));
    }

    /**
     * 見積を受注にする。
     */
    public function storeFromQuote(Quote $quote, CreateOrderFromQuoteAction $action): JsonResponse
    {
        return (new ShowOrderResource($action($quote->id)))->response()->setStatusCode(201);
    }

    public function cancel(Order $order, CancelOrderAction $action): ShowOrderResource
    {
        return new ShowOrderResource($action($order->id));
    }
}
