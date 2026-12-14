<?php

namespace App\Http\Resources\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Resource の `can`（操作名 → 真偽値）を、Policy の判定から作る。
 */
trait WithAbilities
{
    /**
     * @param  list<string>  $abilities
     * @return array<string, bool>
     */
    protected function abilities(Model $model, array $abilities): array
    {
        $can = [];
        foreach ($abilities as $ability) {
            $can[$ability] = Gate::allows($ability, $model);
        }

        return $can;
    }
}
