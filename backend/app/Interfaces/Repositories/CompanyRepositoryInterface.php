<?php

namespace App\Interfaces\Repositories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface CompanyRepositoryInterface
{
    /**
     * 行ロック（`lockForUpdate`）をかけて最新の行を取り直す。トランザクション内で使う。
     */
    public function lockById(string $id): Company;

    /**
     * 企業を作る（`lock_version` の初期値を含む行を、担当営業つきで返す）。
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Company;

    /**
     * 楽観ロックつきの更新。更新後の行を返す。版が違えば ConflictException。
     *
     * @param  Company  $model
     * @param  array<string, mixed>  $attributes
     * @return Company
     */
    public function updateWithLockVersion(Model $model, int $expectedVersion, array $attributes): Model;

    public function delete(Company $company): void;

    /**
     * 同じ会社名の企業があるか（アーカイブ済みも数える）。編集中の企業自身は `$excludeId` で除く。
     */
    public function existsByName(string $name, ?string $excludeId = null): bool;

    /**
     * 削除を止める参照の件数（表名 → 件数）。判断は Action が行う。
     * 担当者・商談などの表を作る Issue が、ここへ追加する。
     *
     * @return array<string, int>
     */
    public function referenceCounts(Company $company): array;

    /**
     * 担当営業つきで取り直す（Resource 用）。
     */
    public function withOwner(Company $company): Company;

    /**
     * 帳票に写す、今の企業の会社名・郵便番号・住所（見積の `customer_*`）。
     *
     * @return array{customer_name: string, customer_postal_code: string|null, customer_address: string|null}
     */
    public function customerSnapshot(string $companyId): array;

    /**
     * 検索・絞り込み・並び替えつきの一覧（担当営業つき）。
     *
     * @param  array{q?: string, status?: int, industry?: string, owner_id?: string, department_id?: string, include_archived?: bool}  $filters
     * @return LengthAwarePaginator<int, Company>
     */
    public function paginate(array $filters, ?string $sort): LengthAwarePaginator;
}
