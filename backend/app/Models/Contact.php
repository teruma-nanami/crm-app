<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $company_id
 * @property string $name
 * @property string|null $department
 * @property string|null $title
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $memo
 * @property CarbonInterface|null $archived_at
 * @property int $lock_version
 * @property CarbonInterface $updated_at
 */
class Contact extends Model
{
    use HasUlids;

    /**
     * 一括代入を許可する属性。所属企業は作成時だけ指定し、更新では変えない。
     *
     * @var list<string>
     */
    protected $fillable = [
        'company_id',
        'name',
        'department',
        'title',
        'email',
        'phone',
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
     * @return HasMany<Activity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    /**
     * @return HasMany<Deal, $this>
     */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    /**
     * アーカイブされていない担当者だけに絞る。
     *
     * @param  Builder<Contact>  $query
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
