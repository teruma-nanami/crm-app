<?php

namespace App\Http\Resources\Deal;

use App\Models\Deal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * ボードの1列。リソースは `DealRepository::board()` の1要素（配列）。
 */
class BoardColumnResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array{stage: int, count: int, total_amount: int, cards: iterable<Deal>, has_more: bool} $column */
        $column = $this->resource;

        return [
            'stage' => $column['stage'],
            'count' => $column['count'],
            'total_amount' => $column['total_amount'],
            'cards' => BoardCardResource::collection($column['cards'])->resolve($request),
            'has_more' => $column['has_more'],
        ];
    }
}
