<?php

namespace App\Http\Resources\Order;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndexOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Order $order */
        $order = $this->resource;

        return [
            'id' => $order->id,
            'number' => $order->number,
            'status' => $order->status->value,
            'company' => [
                'id' => $order->company->id,
                'name' => $order->customer_name,
            ],
            'deal' => [
                'id' => $order->deal->id,
                'name' => $order->deal->name,
            ],
            'owner' => [
                'id' => $order->owner->id,
                'name' => $order->owner->name,
            ],
            'ordered_on' => $order->ordered_on->toDateString(),
            'total' => $order->total,
        ];
    }
}
