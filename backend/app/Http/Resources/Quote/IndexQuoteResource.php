<?php

namespace App\Http\Resources\Quote;

use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndexQuoteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Quote $quote */
        $quote = $this->resource;

        return [
            'id' => $quote->id,
            'number' => $quote->number,
            'version' => $quote->version,
            'status' => $quote->status->value,
            'subject' => $quote->subject,
            'company' => [
                'id' => $quote->company->id,
                'name' => $quote->customer_name,
            ],
            'deal' => [
                'id' => $quote->deal->id,
                'name' => $quote->deal->name,
            ],
            'owner' => [
                'id' => $quote->owner->id,
                'name' => $quote->owner->name,
            ],
            'issue_date' => $quote->issue_date->toDateString(),
            'valid_until' => $quote->valid_until->toDateString(),
            'is_expired' => $quote->isExpired(),
            'total' => $quote->total,
            'updated_at' => $quote->updated_at->toIso8601String(),
        ];
    }
}
