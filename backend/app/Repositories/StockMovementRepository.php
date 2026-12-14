<?php

namespace App\Repositories;

use App\Interfaces\Repositories\StockMovementRepositoryInterface;
use App\Models\StockMovement;
use Illuminate\Pagination\LengthAwarePaginator;

class StockMovementRepository implements StockMovementRepositoryInterface
{
    private const PER_PAGE = 20;

    public function create(array $attributes): StockMovement
    {
        return StockMovement::query()->create($attributes);
    }

    public function paginateByProduct(string $productId): LengthAwarePaginator
    {
        return StockMovement::query()
            ->with('user')
            ->where('product_id', $productId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE);
    }
}
