<?php

namespace App\Interfaces\Repositories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ProductRepositoryInterface
{
    /**
     * 行ロック（`lockForUpdate`）をかけて最新の行を取り直す。トランザクション内で使う。
     */
    public function lockById(string $id): Product;

    /**
     * 複数の商品を ID の昇順でロックして取り直す（受注・キャンセルの用。ADR 4）。商品の ID をキーにして返す。
     *
     * @param  list<string>  $ids
     * @return Collection<string, Product>
     */
    public function lockByIds(array $ids): Collection;

    /**
     * 商品を作る（在庫数0・`lock_version` の初期値を含む行を返す）。
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Product;

    /**
     * 楽観ロックつきの更新（商品情報だけ。在庫数は変えない）。更新後の行を返す。版が違えば ConflictException。
     *
     * @param  Product  $model
     * @param  array<string, mixed>  $attributes
     * @return Product
     */
    public function updateWithLockVersion(Model $model, int $expectedVersion, array $attributes): Model;

    /**
     * 在庫数だけを更新する。`lock_version` は変えない（ADR 5）。
     * 在庫の更新の入口（StockMovementApplier）が、商品行をロックしたあとに呼ぶ。
     */
    public function updateStockQuantity(Product $product, int $quantity): Product;

    public function delete(Product $product): void;

    /**
     * 削除を止める参照の件数（表名 → 件数）。判断は Action が行う。
     *
     * @return array<string, int>
     */
    public function referenceCounts(Product $product): array;

    /**
     * 検索・絞り込み・並び替えつきの一覧。
     *
     * @param  array{q?: string, low_stock?: bool, include_archived?: bool}  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(array $filters, ?string $sort): LengthAwarePaginator;

    /**
     * 在庫が発注点を下回っている商品すべて（アーカイブ済みを含む）（毎日の通知用）。
     *
     * @return Collection<int, Product>
     */
    public function lowStock(): Collection;
}
