<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use App\Models\Concerns\CalculatesMoney;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $id
 * @property string $number
 * @property string $base_number
 * @property int $version
 * @property string $deal_id
 * @property string $company_id
 * @property string $owner_id
 * @property QuoteStatus $status
 * @property string $subject
 * @property CarbonInterface $issue_date
 * @property CarbonInterface $valid_until
 * @property string|null $notes
 * @property int $subtotal
 * @property int $tax_rate
 * @property int $tax_amount
 * @property int $total
 * @property string $customer_name
 * @property string|null $customer_postal_code
 * @property string|null $customer_address
 * @property array{name: string, postal_code: string|null, address: string|null, phone: string|null, invoice_registration_number: string|null, bank_account: string|null} $issuer_snapshot
 * @property int $lock_version
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Quote extends Model
{
    use CalculatesMoney;
    use HasUlids;

    /**
     * 一括代入を許可する属性。
     *
     * @var list<string>
     */
    protected $fillable = [
        'number',
        'base_number',
        'version',
        'deal_id',
        'company_id',
        'owner_id',
        'status',
        'subject',
        'issue_date',
        'valid_until',
        'notes',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'total',
        'customer_name',
        'customer_postal_code',
        'customer_address',
        'issuer_snapshot',
    ];

    /**
     * 属性のキャスト。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'status' => QuoteStatus::class,
            'issue_date' => 'date',
            'valid_until' => 'date',
            'subtotal' => 'integer',
            'tax_rate' => 'integer',
            'tax_amount' => 'integer',
            'total' => 'integer',
            'issuer_snapshot' => 'array',
            'lock_version' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Deal, $this>
     */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
     * @return HasMany<QuoteItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class)->orderBy('sort_order');
    }

    /**
     * @return HasOne<Order, $this>
     */
    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    public function isDraft(): bool
    {
        return $this->status === QuoteStatus::Draft;
    }

    /** 有効期限を過ぎているか（今日 > valid_until） */
    public function isExpired(): bool
    {
        return now()->toDateString() > $this->valid_until->toDateString();
    }
}
