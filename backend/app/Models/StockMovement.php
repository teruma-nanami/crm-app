<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 在庫の増減履歴。追加だけで、更新・削除はしないため created_at だけを持つ。
 *
 * @property int $id
 * @property string $product_id
 * @property StockMovementType $type
 * @property int $quantity_change
 * @property int $quantity_after
 * @property string|null $order_id
 * @property string $user_id
 * @property string|null $note
 * @property CarbonInterface $created_at
 */
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    /**
     * 一括代入を許可する属性。
     *
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'type',
        'quantity_change',
        'quantity_after',
        'order_id',
        'user_id',
        'note',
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
            'type' => StockMovementType::class,
            'quantity_change' => 'integer',
            'quantity_after' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
