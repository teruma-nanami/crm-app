<?php

namespace App\Enums;

enum StockMovementType: int
{
    case StockIn = 1;
    case Stocktake = 2;
    case Order = 3;
    case OrderCancel = 4;

    public function label(): string
    {
        return match ($this) {
            self::StockIn => '入庫',
            self::Stocktake => '棚卸し',
            self::Order => '受注',
            self::OrderCancel => '受注キャンセル',
        };
    }
}
