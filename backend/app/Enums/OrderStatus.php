<?php

namespace App\Enums;

enum OrderStatus: int
{
    case Ordered = 1;
    case Invoiced = 2;
    case Cancelled = 3;

    public function label(): string
    {
        return match ($this) {
            self::Ordered => '受注済み',
            self::Invoiced => '請求済み',
            self::Cancelled => 'キャンセル',
        };
    }
}
