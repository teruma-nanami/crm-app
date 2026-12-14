<?php

namespace App\Interfaces\Repositories;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface ActivityRepositoryInterface
{
    /**
     * 行ロック（`lockForUpdate`）をかけて最新の行を取り直す。トランザクション内で使う。
     */
    public function lockById(int $id): Activity;

    /**
     * 活動メモを作る（`lock_version` の初期値を含む行を返す）。
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Activity;

    /**
     * 楽観ロックつきの更新。更新後の行を返す。版が違えば ConflictException。
     *
     * @param  Activity  $model
     * @param  array<string, mixed>  $attributes
     * @return Activity
     */
    public function updateWithLockVersion(Model $model, int $expectedVersion, array $attributes): Model;

    public function delete(Activity $activity): void;

    /**
     * 記録した人と担当者つきで取り直す（Resource 用）。
     */
    public function withRelations(Activity $activity): Activity;

    /**
     * 企業の活動メモ。日時の新しい順。
     *
     * @return LengthAwarePaginator<int, Activity>
     */
    public function paginateByCompany(string $companyId): LengthAwarePaginator;
}
