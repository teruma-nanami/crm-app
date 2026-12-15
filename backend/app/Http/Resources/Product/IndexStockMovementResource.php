<?php

namespace App\Http\Resources\Product;

use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndexStockMovementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var StockMovement $movement */
        $movement = $this->resource;

        return [
            'id' => $movement->id,
            'type' => $movement->type->value,
            'quantity_change' => $movement->quantity_change,
            'quantity_after' => $movement->quantity_after,
            'note' => $movement->note,
            'user' => [
                'id' => $movement->user->id,
                'name' => $movement->user->name,
            ],
            'created_at' => $movement->created_at->toIso8601String(),
        ];
    }
}
