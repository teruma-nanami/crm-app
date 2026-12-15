<?php

namespace App\Repositories;

use App\Enums\QuoteStatus;
use App\Interfaces\Repositories\QuoteRepositoryInterface;
use App\Models\Quote;
use App\Repositories\Concerns\UpdatesWithLockVersion;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class QuoteRepository implements QuoteRepositoryInterface
{
    use UpdatesWithLockVersion;

    private const PER_PAGE = 20;

    /** 並び替えに使える列（API の `sort` の値 → 列名） */
    private const SORTABLE_COLUMNS = [
        'number' => 'number',
        'issue_date' => 'issue_date',
        'total' => 'total',
    ];

    public function dealIdOf(string $id): string
    {
        return Quote::query()->findOrFail($id, ['id', 'deal_id'])->deal_id;
    }

    public function lockById(string $id): Quote
    {
        return Quote::query()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $attributes, array $items): Quote
    {
        $quote = Quote::query()->create($attributes);
        $quote->items()->createMany($items);

        return $this->withDetail($quote->refresh());
    }

    public function replaceItems(Quote $quote, array $items): void
    {
        $quote->items()->delete();
        $quote->items()->createMany($items);
    }

    public function delete(Quote $quote): void
    {
        $quote->delete();
    }

    public function lockSubmittedByDeal(string $dealId): EloquentCollection
    {
        return Quote::query()
            ->where('deal_id', $dealId)
            ->where('status', QuoteStatus::Submitted)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function lockAllByDeal(string $dealId): EloquentCollection
    {
        return Quote::query()
            ->where('deal_id', $dealId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function withDetail(Quote $quote): Quote
    {
        return $quote->load([
            'items',
            'order',
            'deal',
            'company',
            'owner',
        ])->setRelation(
            'versions',
            Quote::query()->where('base_number', $quote->base_number)->orderBy('version')->get(['id', 'number', 'version', 'status']),
        );
    }

    public function detailById(string $id): Quote
    {
        return DB::transaction(fn (): Quote => $this->withDetail(Quote::query()->findOrFail($id)));
    }

    public function paginate(array $filters, ?string $sort): LengthAwarePaginator
    {
        $query = Quote::query()->with(['company', 'deal', 'owner']);

        // 状態に旧版を指定したときは、旧版を除外しない
        $wantsSuperseded = ($filters['include_superseded'] ?? false)
            || ($filters['status'] ?? null) === QuoteStatus::Superseded->value;
        if (! $wantsSuperseded) {
            $query->where('status', '!=', QuoteStatus::Superseded);
        }
        if (isset($filters['q'])) {
            $keyword = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(fn ($q) => $q
                ->where('number', 'like', $keyword)
                ->orWhere('subject', 'like', $keyword)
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

        $column = self::SORTABLE_COLUMNS[ltrim((string) $sort, '-')] ?? null;
        if ($column !== null) {
            $query->orderBy($column, str_starts_with((string) $sort, '-') ? 'desc' : 'asc');
        } else {
            $query->orderByDesc('created_at');
        }

        return $query->orderBy('id')->paginate(self::PER_PAGE);
    }
}
