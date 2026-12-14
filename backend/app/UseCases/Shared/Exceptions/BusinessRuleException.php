<?php

namespace App\UseCases\Shared\Exceptions;

use RuntimeException;

/**
 * 業務上の理由で操作できない（状態が合わない・参照がある・守るべき条件を満たさない）。422 にする。
 */
class BusinessRuleException extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors  項目に結び付く場合の項目別メッセージ
     */
    public function __construct(string $message, private readonly array $errors = [])
    {
        parent::__construct($message);
    }

    /**
     * @return array<string, list<string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
