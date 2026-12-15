<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $code
 * @property string $name
 * @property int $unit_price
 * @property int $stock_quantity
 * @property int $reorder_point
 * @property string|null $memo
 * @property CarbonInterface|null $archived_at
 * @property int $lock_version
 * @property CarbonInterface $updated_at
 * @property-read bool $is_low_stock
 */
class Product extends Model
{
    use HasUlids;

    /**
     * 一括代入を許可する属性。在庫数は、在庫の更新の入口（StockMovementApplier）以外から変えない。
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'unit_price',
        'reorder_point',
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
            'unit_price' => 'integer',
            'stock_quantity' => 'integer',
            'reorder_point' => 'integer',
            'archived_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }

    /**
     * 在庫が発注点を下回っているか（`stock_quantity < reorder_point`）。
     *
     * @return Attribute<bool, never>
     */
    protected function isLowStock(): Attribute
    {
        return Attribute::get(fn (): bool => $this->stock_quantity < $this->reorder_point);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * @return HasMany<QuoteItem, $this>
     */
    public function quoteItems(): HasMany
    {
        return $this->hasMany(QuoteItem::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * アーカイブされていない商品だけに絞る。
     *
     * @param  Builder<Product>  $query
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
