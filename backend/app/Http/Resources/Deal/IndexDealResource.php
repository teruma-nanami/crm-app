<?php

namespace App\Http\Resources\Deal;

use App\Models\Deal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndexDealResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Deal $deal */
        $deal = $this->resource;

        return [
            'id' => $deal->id,
            'name' => $deal->name,
            'company' => [
                'id' => $deal->company->id,
                'name' => $deal->company->name,
            ],
            'owner' => [
                'id' => $deal->owner->id,
                'name' => $deal->owner->name,
            ],
            'amount' => $deal->amount,
            'expected_close_date' => $deal->expected_close_date?->toDateString(),
            'stage' => $deal->stage->value,
            'closed_on' => $deal->closed_on?->toDateString(),
            'archived_at' => $deal->archived_at?->toIso8601String(),
            'updated_at' => $deal->updated_at->toIso8601String(),
        ];
    }
}
