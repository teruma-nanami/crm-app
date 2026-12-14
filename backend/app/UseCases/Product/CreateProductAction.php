<?php

namespace App\UseCases\Product;

use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Models\Product;
use App\UseCases\Shared\AuditTrail;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateProductAction
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly AuditTrail $audit,
        private readonly ProductCodeGuard $codeGuard,
    ) {}

    /**
     * 在庫数は0で作る。商品コードの重複は、検証をすり抜けた同時登録でも 422 にする。
     *
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(array $attributes): Product
    {
        Gate::authorize('create', Product::class);

        try {
            return DB::transaction(function () use ($attributes): Product {
                $product = $this->products->create($attributes);
                $this->audit->created($product);

                return $product;
            });
        } catch (QueryException $e) {
            $this->codeGuard->throwIfDuplicate($e);

            throw $e;
        }
    }
}
