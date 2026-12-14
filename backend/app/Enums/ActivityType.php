<?php

namespace App\Enums;

enum ActivityType: int
{
    case Phone = 1;
    case Visit = 2;
    case Email = 3;
    case OnlineMeeting = 4;
    case Other = 5;

    public function label(): string
    {
        return match ($this) {
            self::Phone => '電話',
            self::Visit => '訪問',
            self::Email => 'メール',
            self::OnlineMeeting => 'オンライン会議',
            self::Other => 'その他',
        };
    }
}
