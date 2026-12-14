<?php

namespace App\UseCases\Auth\Exceptions;

use RuntimeException;

class TooManyLoginAttemptsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('ログインの試行回数が多すぎます。1分後にもう一度お試しください');
    }
}
