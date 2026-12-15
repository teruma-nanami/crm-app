<?php

namespace App\Repositories;

use App\Enums\DealStage;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Models\Deal;
use App\Repositories\Concerns\UpdatesWithLockVersion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class DealRepository implements DealRepositoryInterface
{
    use UpdatesWithLockVersion;

    private const PER_PAGE = 20;

    /** ボードの列ごとのカードの最大件数 */
    private const BOARD_CARD_LIMIT = 50;

    /** ボードの受注・失注の列に出す期間（今日を含めた日数） */
    private const BOARD_CLOSED_DAYS = 90;

    /** 詳細に載せる直近の活動メモの件数 */
    private const DETAIL_ACTIVITY_LIMIT = 20;

    /** 並び替えに使える列（API の `sort` の値 → 列名） */
    private const SORTABLE_COLUMNS = [
        'name' => 'name',
        'amount' => 'amount',
        'expected_close_date' => 'expected_close_date',
        'updated_at' => 'updated_at',
    ];

    public function lockById(string $id): Deal
    {
        return Deal::query()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $attributes): Deal
    {
        return Deal::query()->create($attributes)->refresh()->load(['company', 'contact', 'owner']);
    }

    public function delete(Deal $deal): void
    {
        $deal->delete();
    }

    public function referenceCounts(Deal $deal): array
    {
        // タスクの表がまだないため、活動メモ・見積・受注だけを数える（後続の Issue が表を作るたびに追加する）
        return [
            'activities' => $deal->activities()->count(),
            'quotes' => $deal->quotes()->count(),
            'orders' => $deal->orders()->count(),
        ];
    }

    public function withDetail(Deal $deal): Deal
    {
        return $deal->load([
            'company',
            'contact',
            'owner',
            'quotes' => fn ($query) => $query
                ->with(['company', 'deal', 'owner'])
                ->orderByDesc('created_at')
                ->orderBy('id'),
            'activities' => fn ($query) => $query
                ->with(['user', 'contact', 'deal'])
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->limit(self::DETAIL_ACTIVITY_LIMIT),
        ]);
    }

    public function withRelations(Deal $deal): Deal
    {
        return $deal->load(['company', 'contact', 'owner']);
    }

    public function paginate(array $filters, ?string $sort): LengthAwarePaginator
    {
        $query = Deal::query()->with(['company', 'owner']);

        if (! ($filters['include_archived'] ?? false)) {
            $query->notArchived();
        }
        if (isset($filters['stage'])) {
            $query->where('stage', $filters['stage']);
        }
        $this->applyFilters($query, $filters);

        $column = self::SORTABLE_COLUMNS[ltrim((string) $sort, '-')] ?? null;
        if ($column !== null) {
            $query->orderBy($column, str_starts_with((string) $sort, '-') ? 'desc' : 'asc');
        } else {
            $query->orderByDesc('updated_at');
        }

        return $query->orderBy('id')->paginate(self::PER_PAGE);
    }

    public function board(array $filters): Collection
    {
        $since = now()->subDays(self::BOARD_CLOSED_DAYS - 1)->toDateString();

        $base = function () use ($filters, $since): Builder {
            $query = Deal::query()->notArchived();
            $this->applyFilters($query, $filters);

            // 受注・失注の列は、受注日・失注日が直近90日のものだけ
            return $query->where(function (Builder $q) use ($since): void {
                $q->whereIn('stage', DealStage::openValues())
                    ->orWhere(fn (Builder $closed) => $closed
                        ->whereIn('stage', [DealStage::Won->value, DealStage::Lost->value])
                        ->where('closed_on', '>=', $since));
            });
        };

        $totals = $base()
            ->selectRaw('stage, count(*) as deals_count, coalesce(sum(amount), 0) as total_amount')
            ->groupBy('stage')
            ->get()
            ->keyBy(fn (Deal $row): int => $row->stage->value);

        return collect(DealStage::cases())->map(function (DealStage $stage) use ($base, $totals): array {
            $total = $totals->get($stage->value);
            $count = $total === null ? 0 : (int) $total->getAttribute('deals_count');

            $cards = $count === 0 ? new EloquentCollection : $base()
                ->where('stage', $stage->value)
                ->with(['company', 'owner'])
                ->orderByDesc('updated_at')
                ->orderBy('id')
                ->limit(self::BOARD_CARD_LIMIT)
                ->get();

            return [
                'stage' => $stage->value,
                'count' => $count,
                'total_amount' => $total === null ? 0 : (int) $total->getAttribute('total_amount'),
                'cards' => $cards,
                'has_more' => $count > self::BOARD_CARD_LIMIT,
            ];
        });
    }

    public function paginateByCompany(string $companyId): LengthAwarePaginator
    {
        return Deal::query()
            ->with(['company', 'owner'])
            ->where('company_id', $companyId)
            ->orderByDesc('updated_at')
            ->orderBy('id')
            ->paginate(self::PER_PAGE);
    }

    /**
     * 表とボードで共通の絞り込み。
     *
     * @param  Builder<Deal>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        if (isset($filters['q'])) {
            $keyword = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where('name', 'like', $keyword);
        }
        if (isset($filters['owner_id'])) {
            $query->where('owner_id', $filters['owner_id']);
        }
        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }
        if (isset($filters['department_id'])) {
            $query->whereHas('owner', fn ($q) => $q->where('department_id', $filters['department_id']));
        }
    }
}
