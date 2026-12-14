<?php

namespace App\UseCases\Product;

use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Database\QueryException;

/**
 * 商品コードの一意制約違反（検証と保存の間の同時登録）を、検証と同じ 422 に変える。
 */
class ProductCodeGuard
{
    private const SQLSTATE_INTEGRITY_CONSTRAINT = '23000';

    private const MYSQL_ERROR_DUPLICATE_ENTRY = 1062;

    private const MESSAGE = 'この商品コードは既に使われています';

    public function throwIfDuplicate(QueryException $e): void
    {
        if ($e->getCode() === self::SQLSTATE_INTEGRITY_CONSTRAINT
            && ($e->errorInfo[1] ?? null) === self::MYSQL_ERROR_DUPLICATE_ENTRY) {
            throw new BusinessRuleException(self::MESSAGE, ['code' => [self::MESSAGE]]);
        }
    }
}
