<?php

namespace App\Interfaces\Repositories;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface ContactRepositoryInterface
{
    /**
     * 行ロック（`lockForUpdate`）をかけて最新の行を取り直す。トランザクション内で使う。
     * 所属企業（Policy の判定に使う）も読み込む。
     */
    public function lockById(string $id): Contact;

    /**
     * 担当者を作る（`lock_version` の初期値を含む行を、所属企業つきで返す）。
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Contact;

    /**
     * 楽観ロックつきの更新。更新後の行を返す。版が違えば ConflictException。
     *
     * @param  Contact  $model
     * @param  array<string, mixed>  $attributes
     * @return Contact
     */
    public function updateWithLockVersion(Model $model, int $expectedVersion, array $attributes): Model;

    public function delete(Contact $contact): void;

    /**
     * 削除を止める参照の件数（表名 → 件数）。判断は Action が行う。
     * 問い合わせの表を作る Issue が、ここへ追加する。
     *
     * @return array<string, int>
     */
    public function referenceCounts(Contact $contact): array;

    /**
     * 所属企業と、関連する商談・直近の活動メモつきで取り直す（詳細の Resource 用）。
     */
    public function withDetail(Contact $contact): Contact;

    /**
     * 所属企業つきで取り直す（作成・更新・状態変更の Resource 用）。
     */
    public function withCompany(Contact $contact): Contact;

    /**
     * 検索・絞り込みつきの一覧（所属企業つき）。
     *
     * @param  array{q?: string, company_id?: string, include_archived?: bool}  $filters
     * @return LengthAwarePaginator<int, Contact>
     */
    public function paginate(array $filters): LengthAwarePaginator;
}
