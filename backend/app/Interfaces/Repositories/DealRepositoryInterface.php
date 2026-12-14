<?php

namespace App\Interfaces\Repositories;

use App\Models\Deal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface DealRepositoryInterface
{
    /**
     * 行ロック（`lockForUpdate`）をかけて最新の行を取り直す。トランザクション内で使う。
     */
    public function lockById(string $id): Deal;

    /**
     * 商談を作る（`lock_version` の初期値を含む行を、関連つきで返す）。
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Deal;

    /**
     * 楽観ロックつきの更新。更新後の行を返す。版が違えば ConflictException。
     *
     * @param  Deal  $model
     * @param  array<string, mixed>  $attributes
     * @return Deal
     */
    public function updateWithLockVersion(Model $model, int $expectedVersion, array $attributes): Model;

    public function delete(Deal $deal): void;

    /**
     * 削除・企業の変更を止める参照の件数（表名 → 件数）。判断は Action が行う。
     * 見積・受注・タスクの表を作る Issue が、ここへ追加する。
     *
     * @return array<string, int>
     */
    public function referenceCounts(Deal $deal): array;

    /**
     * 企業・担当者・担当営業と、直近の活動メモつきで取り直す（詳細の Resource 用）。
     */
    public function withDetail(Deal $deal): Deal;

    /**
     * 企業・担当者・担当営業つきで取り直す（作成・更新・状態変更の Resource 用）。
     */
    public function withRelations(Deal $deal): Deal;

    /**
     * 検索・絞り込みつきの表の一覧。
     *
     * @param  array{q?: string, stage?: int, owner_id?: string, company_id?: string, department_id?: string, include_archived?: bool}  $filters
     * @return LengthAwarePaginator<int, Deal>
     */
    public function paginate(array $filters, ?string $sort): LengthAwarePaginator;

    /**
     * ボード。ステージ1〜7の列を、0件の列も含めて返す。受注・失注は直近90日（今日を含む）の `closed_on` だけを対象にする。
     * アーカイブした商談は含めない。
     *
     * @param  array{q?: string, owner_id?: string, company_id?: string, department_id?: string}  $filters
     * @return Collection<int, array{stage: int, count: int, total_amount: int, cards: \Illuminate\Database\Eloquent\Collection<int, Deal>, has_more: bool}>
     */
    public function board(array $filters): Collection;

    /**
     * 企業詳細の「商談」タブ。更新日の新しい順。アーカイブを含む。
     *
     * @return LengthAwarePaginator<int, Deal>
     */
    public function paginateByCompany(string $companyId): LengthAwarePaginator;
}
