<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $number
 * @property string $quote_id
 * @property string $deal_id
 * @property string $company_id
 * @property string $owner_id
 * @property OrderStatus $status
 * @property CarbonInterface $ordered_on
 * @property CarbonInterface|null $cancelled_at
 * @property int $subtotal
 * @property int $tax_rate
 * @property int $tax_amount
 * @property int $total
 * @property string $customer_name
 * @property string|null $customer_postal_code
 * @property string|null $customer_address
 * @property array{name: string, postal_code: string|null, address: string|null, phone: string|null, invoice_registration_number: string|null, bank_account: string|null} $issuer_snapshot
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 */
class Order extends Model
{
    use HasUlids;

    /**
     * 一括代入を許可する属性。
     *
     * @var list<string>
     */
    protected $fillable = [
        'number',
        'quote_id',
        'deal_id',
        'company_id',
        'owner_id',
        'status',
        'ordered_on',
        'cancelled_at',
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
            'status' => OrderStatus::class,
            'ordered_on' => 'date',
            'cancelled_at' => 'datetime',
            'subtotal' => 'integer',
            'tax_rate' => 'integer',
            'tax_amount' => 'integer',
            'total' => 'integer',
            'issuer_snapshot' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Quote, $this>
     */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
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
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('sort_order');
    }

    /** 請求前で、キャンセルできる状態か */
    public function isOrdered(): bool
    {
        return $this->status === OrderStatus::Ordered;
    }
}
