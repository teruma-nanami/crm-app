<?php

namespace App\Repositories;

use App\Interfaces\Repositories\ProductRepositoryInterface;
use App\Models\Product;
use App\Repositories\Concerns\UpdatesWithLockVersion;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ProductRepository implements ProductRepositoryInterface
{
    use UpdatesWithLockVersion;

    private const PER_PAGE = 20;

    /** 並び替えに使える列（API の `sort` の値 → 列名） */
    private const SORTABLE_COLUMNS = [
        'code' => 'code',
        'name' => 'name',
        'stock_quantity' => 'stock_quantity',
    ];

    public function lockById(string $id): Product
    {
        return Product::query()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $attributes): Product
    {
        return Product::query()->create($attributes)->refresh();
    }

    public function updateStockQuantity(Product $product, int $quantity): Product
    {
        $product->stock_quantity = $quantity;
        $product->save();

        return $product;
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    public function referenceCounts(Product $product): array
    {
        // 受注明細の表がまだないため、在庫の増減履歴・見積明細だけを数える（後続の Issue が表を作るたびに追加する）
        return [
            'stock_movements' => $product->stockMovements()->count(),
            'quote_items' => $product->quoteItems()->count(),
        ];
    }

    public function paginate(array $filters, ?string $sort): LengthAwarePaginator
    {
        $query = Product::query();

        if (! ($filters['include_archived'] ?? false)) {
            $query->notArchived();
        }
        if (isset($filters['q'])) {
            $keyword = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(fn ($q) => $q->where('code', 'like', $keyword)->orWhere('name', 'like', $keyword));
        }
        if ($filters['low_stock'] ?? false) {
            $query->whereColumn('stock_quantity', '<', 'reorder_point');
        }

        $column = self::SORTABLE_COLUMNS[ltrim((string) $sort, '-')] ?? null;
        if ($column !== null) {
            $query->orderBy($column, str_starts_with((string) $sort, '-') ? 'desc' : 'asc');
        } else {
            $query->orderBy('code');
        }

        return $query->orderBy('id')->paginate(self::PER_PAGE);
    }

    public function lowStock(): Collection
    {
        return Product::query()
            ->whereColumn('stock_quantity', '<', 'reorder_point')
            ->orderBy('code')
            ->get();
    }
}
