<?php

namespace App\Interfaces\Repositories;

use App\Models\StockMovement;
use Illuminate\Pagination\LengthAwarePaginator;

interface StockMovementRepositoryInterface
{
    /**
     * 在庫の増減履歴を1行追加する。履歴は更新・削除しない。
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): StockMovement;

    /**
     * 商品の増減履歴（新しい順。操作した人つき）。
     *
     * @return LengthAwarePaginator<int, StockMovement>
     */
    public function paginateByProduct(string $productId): LengthAwarePaginator;
}
