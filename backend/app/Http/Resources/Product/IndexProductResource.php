<?php

namespace App\Http\Resources\Product;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndexProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource;

        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'unit_price' => $product->unit_price,
            'stock_quantity' => $product->stock_quantity,
            'reorder_point' => $product->reorder_point,
            'is_low_stock' => $product->is_low_stock,
            'archived_at' => $product->archived_at?->toIso8601String(),
            'updated_at' => $product->updated_at->toIso8601String(),
        ];
    }
}
