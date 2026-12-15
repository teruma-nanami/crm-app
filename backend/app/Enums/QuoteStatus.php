<?php

namespace App\Enums;

enum QuoteStatus: int
{
    case Draft = 1;
    case Submitted = 2;
    case Ordered = 3;
    case Lost = 4;
    case Superseded = 5;

    public function label(): string
    {
        return match ($this) {
            self::Draft => '下書き',
            self::Submitted => '提出済み',
            self::Ordered => '受注',
            self::Lost => '失注',
            self::Superseded => '旧版',
        };
    }
}
