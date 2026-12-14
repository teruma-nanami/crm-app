<?php

namespace App\Repositories\Concerns;

use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * 楽観ロック（ADR 5）。`UPDATE ... WHERE id = ? AND lock_version = ?` で更新し、
 * 0件なら 409 にする。成功したら `lock_version` を1増やし、更新後の行を取り直して返す。
 */
trait UpdatesWithLockVersion
{
    /**
     * 呼び出し側（Action）が行ロックを取ったあとの、トランザクション内で使う。
     *
     * @param  array<string, mixed>  $attributes  更新する属性（`$fillable` の範囲。Model のキャストを通す）
     */
    public function updateWithLockVersion(Model $model, int $expectedVersion, array $attributes): Model
    {
        // キャスト（パスワードのハッシュ化・enum など）を通した保存用の値を作る
        $values = Arr::only(
            (clone $model)->fill($attributes)->getAttributes(),
            array_keys($attributes),
        );

        $affected = $model->newQuery()
            ->whereKey($model->getKey())
            ->where('lock_version', $expectedVersion)
            ->update([...$values, 'lock_version' => DB::raw('lock_version + 1')]);

        if ($affected === 0) {
            throw new ConflictException;
        }

        return $model->newQuery()->findOrFail($model->getKey());
    }
}
