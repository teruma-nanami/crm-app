<?php

namespace App\Enums;

enum UserRole: int
{
    case Admin = 1;
    case Sales = 2;
    case Viewer = 3;

    public function label(): string
    {
        return match ($this) {
            self::Admin => '管理者',
            self::Sales => '営業',
            self::Viewer => '閲覧のみ',
        };
    }
}
