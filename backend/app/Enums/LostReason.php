<?php

namespace App\Enums;

enum LostReason: int
{
    case Price = 1;
    case Competitor = 2;
    case Timing = 3;
    case Other = 4;

    public function label(): string
    {
        return match ($this) {
            self::Price => '価格',
            self::Competitor => '競合',
            self::Timing => '時期',
            self::Other => 'その他',
        };
    }
}
