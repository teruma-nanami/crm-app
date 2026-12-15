<?php

namespace App\Models;

use App\Enums\DealStage;
use App\Enums\LostReason;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $company_id
 * @property string|null $contact_id
 * @property string $owner_id
 * @property string $name
 * @property int $amount
 * @property CarbonInterface|null $expected_close_date
 * @property DealStage $stage
 * @property LostReason|null $lost_reason
 * @property string|null $lost_note
 * @property CarbonInterface|null $closed_on
 * @property CarbonInterface|null $archived_at
 * @property int $lock_version
 * @property CarbonInterface $updated_at
 */
class Deal extends Model
{
    use HasUlids;

    /**
     * 一括代入を許可する属性。
     *
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'contact_id',
        'owner_id',
        'name',
        'amount',
        'expected_close_date',
        'stage',
        'lost_reason',
        'lost_note',
        'closed_on',
        'archived_at',
    ];

    /**
     * 属性のキャスト。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'expected_close_date' => 'date',
            'stage' => DealStage::class,
            'lost_reason' => LostReason::class,
            'closed_on' => 'date',
            'archived_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<Activity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    /**
     * @return HasMany<Quote, $this>
     */
    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * アーカイブされていない商談だけに絞る。
     *
     * @param  Builder<Deal>  $query
     */
    public function scopeNotArchived(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    /** 受注・失注で終了していないか */
    public function isOpen(): bool
    {
        return $this->stage->isOpen();
    }
}
