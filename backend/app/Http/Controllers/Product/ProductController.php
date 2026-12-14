<?php

namespace App\Http\Controllers\Product;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\IndexProductRequest;
use App\Http\Requests\Product\StockInRequest;
use App\Http\Requests\Product\StocktakeRequest;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\Product\IndexProductResource;
use App\Http\Resources\Product\IndexStockMovementResource;
use App\Http\Resources\Product\ShowProductResource;
use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Interfaces\Repositories\StockMovementRepositoryInterface;
use App\Models\Product;
use App\UseCases\Product\ArchiveProductAction;
use App\UseCases\Product\CreateProductAction;
use App\UseCases\Product\DeleteProductAction;
use App\UseCases\Product\StockInAction;
use App\UseCases\Product\StocktakeAction;
use App\UseCases\Product\UnarchiveProductAction;
use App\UseCases\Product\UpdateProductAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProductController extends Controller
{
    public function index(IndexProductRequest $request, ProductRepositoryInterface $products): AnonymousResourceCollection
    {
        return IndexProductResource::collection($products->paginate($request->filters(), $request->sort()));
    }

    public function store(StoreProductRequest $request, CreateProductAction $action): JsonResponse
    {
        return (new ShowProductResource($action($request->payload())))->response()->setStatusCode(201);
    }

    public function show(Product $product): ShowProductResource
    {
        return new ShowProductResource($product);
    }

    public function update(UpdateProductRequest $request, Product $product, UpdateProductAction $action): ShowProductResource
    {
        return new ShowProductResource($action($product->id, $request->lockVersion(), $request->payload()));
    }

    public function archive(Product $product, ArchiveProductAction $action): ShowProductResource
    {
        return new ShowProductResource($action($product->id));
    }

    public function unarchive(Product $product, UnarchiveProductAction $action): ShowProductResource
    {
        return new ShowProductResource($action($product->id));
    }

    public function destroy(Product $product, DeleteProductAction $action): Response
    {
        $action($product->id);

        return response()->noContent();
    }

    public function stockMovements(Product $product, StockMovementRepositoryInterface $movements): AnonymousResourceCollection
    {
        return IndexStockMovementResource::collection($movements->paginateByProduct($product->id));
    }

    public function stockIn(StockInRequest $request, Product $product, StockInAction $action): ShowProductResource
    {
        return new ShowProductResource($action($product->id, $request->quantity(), $request->note()));
    }

    public function stocktake(StocktakeRequest $request, Product $product, StocktakeAction $action): ShowProductResource
    {
        return new ShowProductResource($action($product->id, $request->quantity(), $request->note()));
    }
}
