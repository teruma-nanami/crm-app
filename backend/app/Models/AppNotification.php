<?php

namespace App\Models;

use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * アプリ内通知。更新するのは既読（read_at）だけのため、created_at だけを持つ。
 *
 * @property int $id
 * @property string $user_id
 * @property NotificationType $type
 * @property string $subject_type
 * @property string $subject_id
 * @property string $message
 * @property Carbon $notify_date
 * @property Carbon|null $read_at
 * @property Carbon $created_at
 */
class AppNotification extends Model
{
    public const UPDATED_AT = null;

    /**
     * 一括代入を許可する属性。
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'type',
        'subject_type',
        'subject_id',
        'message',
        'notify_date',
        'read_at',
        'created_at',
    ];

    /**
     * 属性のキャスト。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => NotificationType::class,
            'notify_date' => 'date',
            'read_at' => 'datetime',
        ];
    }
}
