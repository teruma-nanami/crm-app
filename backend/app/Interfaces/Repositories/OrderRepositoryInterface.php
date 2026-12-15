<?php

namespace App\Interfaces\Repositories;

use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    /**
     * 行ロック（`lockForUpdate`）をかけて最新の行を取り直す。トランザクション内で使う。
     */
    public function lockById(string $id): Order;

    /**
     * 受注と明細を作る（明細つきで返す）。見積から受注は1件だけで、2件目は一意制約違反（UniqueConstraintViolationException）。
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $items  明細（sort_order・product_id・name・product_code・quantity・unit_price・amount）
     */
    public function create(array $attributes, array $items): Order;

    /**
     * キャンセルにする（キャンセルの日時を入れる）。受注は版を持たず、呼び出し側が受注行をロックしてから使う。更新後の行を返す。
     */
    public function markCancelled(Order $order, CarbonImmutable $now): Order;

    /**
     * 明細・見積・商談・企業・担当営業つきで取り直す（Resource 用）。
     */
    public function withDetail(Order $order): Order;

    /**
     * 受注本体・明細・関連を、同じトランザクションの中で読む。
     */
    public function detailById(string $id): Order;

    /**
     * 検索・絞り込みつきの一覧。
     *
     * @param  array{q?: string, status?: int, owner_id?: string, company_id?: string, ordered_from?: string, ordered_to?: string}  $filters
     * @return LengthAwarePaginator<int, Order>
     */
    public function paginate(array $filters, ?string $sort): LengthAwarePaginator;
}
