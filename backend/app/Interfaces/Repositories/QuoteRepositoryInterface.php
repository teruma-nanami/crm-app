<?php

namespace App\Interfaces\Repositories;

use App\Models\Quote;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface QuoteRepositoryInterface
{
    /**
     * 見積の商談の ID（商談 → 見積の順にロックするため、見積より先に商談をロックする用）。
     * 見積がなければ 404。
     */
    public function dealIdOf(string $id): string;

    /**
     * 行ロック（`lockForUpdate`）をかけて最新の行を取り直す。トランザクション内で使う。
     */
    public function lockById(string $id): Quote;

    /**
     * 見積と明細を作る（明細つきで返す）。
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $items  明細（sort_order・product_id・name・product_code・quantity・unit_price・amount）
     */
    public function create(array $attributes, array $items): Quote;

    /**
     * 楽観ロックつきの更新。更新後の行を返す。版が違えば ConflictException。
     *
     * @param  Quote  $model
     * @param  array<string, mixed>  $attributes
     * @return Quote
     */
    public function updateWithLockVersion(Model $model, int $expectedVersion, array $attributes): Model;

    /**
     * 明細を全部入れ替える。
     *
     * @param  list<array<string, mixed>>  $items
     */
    public function replaceItems(Quote $quote, array $items): void;

    public function delete(Quote $quote): void;

    /**
     * 同じ商談の提出済みの見積を、ID の昇順でロックして取る（失注で見積を失注にする用）。
     *
     * @return EloquentCollection<int, Quote>
     */
    public function lockSubmittedByDeal(string $dealId): EloquentCollection;

    /**
     * 同じ商談の全見積を、ID の昇順でロックして取る（受注にする用。ADR 4）。
     *
     * @return EloquentCollection<int, Quote>
     */
    public function lockAllByDeal(string $dealId): EloquentCollection;

    /**
     * 明細・受注・同じ番号の版の一覧・商談・企業・担当営業つきで取り直す（詳細の Resource 用）。
     */
    public function withDetail(Quote $quote): Quote;

    /**
     * 見積本体・明細・関連を、同じトランザクションの中で読む（更新と重なっても合計と明細が食い違わない）。
     */
    public function detailById(string $id): Quote;

    /**
     * 検索・絞り込みつきの一覧。旧版は `include_superseded` のときだけ含める。
     *
     * @param  array{q?: string, status?: int, owner_id?: string, company_id?: string, include_superseded?: bool}  $filters
     * @return LengthAwarePaginator<int, Quote>
     */
    public function paginate(array $filters, ?string $sort): LengthAwarePaginator;
}
