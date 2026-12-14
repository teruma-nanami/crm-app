<?php

namespace App\UseCases\Shared\Exceptions;

use RuntimeException;

/**
 * 楽観ロック（lock_version）の不一致。409 にする（ADR 5）。
 */
class ConflictException extends RuntimeException
{
    public function __construct(string $message = 'ほかのユーザーが先に更新しました。画面を再読み込みしてから、もう一度操作してください')
    {
        parent::__construct($message);
    }
}
