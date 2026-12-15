<?php

namespace App\Repositories;

use App\Enums\OrderStatus;
use App\Interfaces\Repositories\OrderRepositoryInterface;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrderRepository implements OrderRepositoryInterface
{
    private const PER_PAGE = 20;

    /** 並び替えに使える列（API の `sort` の値 → 列名） */
    private const SORTABLE_COLUMNS = [
        'number' => 'number',
        'ordered_on' => 'ordered_on',
        'total' => 'total',
    ];

    public function lockById(string $id): Order
    {
        return Order::query()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $attributes, array $items): Order
    {
        $order = Order::query()->create($attributes);
        $order->items()->createMany($items);

        return $this->withDetail($order->refresh());
    }

    public function markCancelled(Order $order, CarbonImmutable $now): Order
    {
        $order->status = OrderStatus::Cancelled;
        $order->cancelled_at = $now;
        $order->save();

        return $this->withDetail($order->refresh());
    }

    public function withDetail(Order $order): Order
    {
        return $order->load(['items', 'quote', 'deal', 'company', 'owner']);
    }

    public function detailById(string $id): Order
    {
        return DB::transaction(fn (): Order => $this->withDetail(Order::query()->findOrFail($id)));
    }

    public function paginate(array $filters, ?string $sort): LengthAwarePaginator
    {
        $query = Order::query()->with(['company', 'deal', 'owner']);

        if (isset($filters['q'])) {
            $keyword = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(fn ($q) => $q
                ->where('number', 'like', $keyword)
                ->orWhere('customer_name', 'like', $keyword));
        }
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['owner_id'])) {
            $query->where('owner_id', $filters['owner_id']);
        }
        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }
        if (isset($filters['ordered_from'])) {
            $query->where('ordered_on', '>=', $filters['ordered_from']);
        }
        if (isset($filters['ordered_to'])) {
            $query->where('ordered_on', '<=', $filters['ordered_to']);
        }

        $column = self::SORTABLE_COLUMNS[ltrim((string) $sort, '-')] ?? null;
        if ($column !== null) {
            $query->orderBy($column, str_starts_with((string) $sort, '-') ? 'desc' : 'asc');
        } else {
            $query->orderByDesc('ordered_on')->orderByDesc('created_at');
        }

        return $query->orderBy('id')->paginate(self::PER_PAGE);
    }
}
