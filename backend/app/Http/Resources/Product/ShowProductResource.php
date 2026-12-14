<?php

namespace App\Http\Resources\Product;

use App\Http\Resources\Concerns\WithAbilities;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShowProductResource extends JsonResource
{
    use WithAbilities;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource;

        $can = $this->abilities($product, ['update', 'archive', 'unarchive', 'delete', 'stockIn', 'stocktake']);
        // 表示用の `can` は、権限に加えて今の状態で許される操作だけを true にする
        $can['archive'] = $can['archive'] && ! $product->isArchived();
        $can['unarchive'] = $can['unarchive'] && $product->isArchived();

        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'unit_price' => $product->unit_price,
            'stock_quantity' => $product->stock_quantity,
            'reorder_point' => $product->reorder_point,
            'is_low_stock' => $product->is_low_stock,
            'memo' => $product->memo,
            'archived_at' => $product->archived_at?->toIso8601String(),
            'lock_version' => $product->lock_version,
            'updated_at' => $product->updated_at->toIso8601String(),
            'can' => $can,
        ];
    }
}
