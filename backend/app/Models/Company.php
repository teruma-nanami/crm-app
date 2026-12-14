<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $name
 * @property string|null $industry
 * @property string|null $postal_code
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $website
 * @property CompanyStatus $status
 * @property string $owner_id
 * @property string|null $memo
 * @property CarbonInterface|null $archived_at
 * @property int $lock_version
 * @property CarbonInterface $updated_at
 */
class Company extends Model
{
    use HasUlids;

    /**
     * 一括代入を許可する属性。
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'industry',
        'postal_code',
        'address',
        'phone',
        'website',
        'status',
        'owner_id',
        'memo',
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
            'status' => CompanyStatus::class,
            'archived_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * アーカイブされていない企業だけに絞る。
     *
     * @param  Builder<Company>  $query
     */
    public function scopeNotArchived(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }
}
