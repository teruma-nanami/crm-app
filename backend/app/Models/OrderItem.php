<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $order_id
 * @property int $sort_order
 * @property string|null $product_id
 * @property string $name
 * @property string|null $product_code
 * @property int $quantity
 * @property int $unit_price
 * @property int $amount
 */
class OrderItem extends Model
{
    public $timestamps = false;

    /**
     * 一括代入を許可する属性。
     *
     * @var list<string>
     */
    protected $fillable = [
        'order_id',
        'sort_order',
        'product_id',
        'name',
        'product_code',
        'quantity',
        'unit_price',
        'amount',
    ];

    /**
     * 属性のキャスト。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'amount' => 'integer',
        ];
    }
}
