<?php

namespace App\Interfaces\Repositories;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserRepositoryInterface
{
    /**
     * 行ロック（`lockForUpdate`）をかけて最新の行を取り直す。トランザクション内で使う。
     */
    public function lockById(string $id): User;

    /**
     * 有効な管理者の行を、ID の昇順にすべて行ロックして取る（ADR 4。ロック順を固定してデッドロックを避ける）。
     *
     * @return Collection<int, User>
     */
    public function lockActiveAdmins(): Collection;

    /**
     * 有効な管理者と営業全員の ID（在庫不足の通知先）。
     *
     * @return list<string>
     */
    public function activeAdminAndSalesIds(): array;

    /**
     * パスワードを更新する（ハッシュ化は Model のキャストで行う）。
     */
    public function updatePassword(User $user, string $password): User;

    /**
     * ユーザーを作る（`lock_version` の初期値を含む行を返す）。
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User;

    /**
     * 楽観ロックつきの更新。更新後の行を返す。版が違えば ConflictException。
     *
     * @param  User  $model
     * @param  array<string, mixed>  $attributes
     * @return User
     */
    public function updateWithLockVersion(Model $model, int $expectedVersion, array $attributes): Model;

    /**
     * 一覧（部署つき）。
     *
     * @param  array{q?: string, department_id?: string, role?: int, is_active?: bool}  $filters
     * @param  string|null  $sort  許可した列名。`-` を付けると降順。許可していない値は既定の並び
     * @return LengthAwarePaginator<int, User>
     */
    public function paginate(array $filters, ?string $sort): LengthAwarePaginator;
}
