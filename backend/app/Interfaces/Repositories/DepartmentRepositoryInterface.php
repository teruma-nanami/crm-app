<?php

namespace App\Interfaces\Repositories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

interface DepartmentRepositoryInterface
{
    /**
     * 行ロック（`lockForUpdate`）をかけて最新の行を取り直す。トランザクション内で使う。
     */
    public function lockById(string $id): Department;

    /**
     * 部署を作る（`lock_version` の初期値を含む行を返す）。
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Department;

    /**
     * 楽観ロックつきの更新。更新後の行を返す。版が違えば ConflictException。
     *
     * @param  Department  $model
     * @param  array<string, mixed>  $attributes
     * @return Department
     */
    public function updateWithLockVersion(Model $model, int $expectedVersion, array $attributes): Model;

    public function delete(Department $department): void;

    /**
     * 削除を止める参照の件数（表名 → 件数）。判断は Action が行う。
     *
     * @return array<string, int>
     */
    public function referenceCounts(Department $department): array;

    /**
     * 名前順の一覧（所属人数 `users_count` つき）。
     *
     * @return LengthAwarePaginator<int, Department>
     */
    public function paginate(): LengthAwarePaginator;
}
