<?php

namespace App\Enums;

enum CompanyStatus: int
{
    case Prospect = 1;
    case Active = 2;
    case Dormant = 3;

    public function label(): string
    {
        return match ($this) {
            self::Prospect => '見込み',
            self::Active => '取引中',
            self::Dormant => '休眠',
        };
    }
}
