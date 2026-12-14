<?php

namespace App\Models;

use App\Enums\ActivityType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $company_id
 * @property string|null $contact_id
 * @property string|null $deal_id
 * @property string $user_id
 * @property ActivityType $type
 * @property CarbonInterface $occurred_at
 * @property string $content
 * @property int $lock_version
 * @property CarbonInterface $updated_at
 */
class Activity extends Model
{
    /**
     * 一括代入を許可する属性。所属企業は作成時だけ指定し、更新では変えない。
     *
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'contact_id',
        'deal_id',
        'user_id',
        'type',
        'occurred_at',
        'content',
    ];

    /**
     * 属性のキャスト。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
            'occurred_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<Deal, $this>
     */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }
}
