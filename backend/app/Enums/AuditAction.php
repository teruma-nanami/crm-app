<?php

namespace App\Enums;

enum AuditAction: int
{
    case Created = 1;
    case Updated = 2;
    case Deleted = 3;
    case StateChanged = 4;

    public function label(): string
    {
        return match ($this) {
            self::Created => '作成',
            self::Updated => '更新',
            self::Deleted => '削除',
            self::StateChanged => '状態変更',
        };
    }
}
