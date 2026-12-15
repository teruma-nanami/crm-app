<?php

namespace App\Http\Resources\Order;

use App\Http\Resources\Concerns\WithAbilities;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShowOrderResource extends JsonResource
{
    use WithAbilities;

    /**
     * 請求へのリンクは、請求の表を作る Issue（#13）で追加する。
     *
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
            'ordered_on' => $order->ordered_on->toDateString(),
            'cancelled_at' => $order->cancelled_at?->toIso8601String(),
            'subtotal' => $order->subtotal,
            'tax_rate' => $order->tax_rate,
            'tax_amount' => $order->tax_amount,
            'total' => $order->total,
            'customer' => [
                'name' => $order->customer_name,
                'postal_code' => $order->customer_postal_code,
                'address' => $order->customer_address,
            ],
            'issuer' => $order->issuer_snapshot,
            'quote' => [
                'id' => $order->quote->id,
                'number' => $order->quote->number,
            ],
            'deal' => [
                'id' => $order->deal->id,
                'name' => $order->deal->name,
            ],
            'company' => [
                'id' => $order->company->id,
                'name' => $order->company->name,
            ],
            'owner' => [
                'id' => $order->owner->id,
                'name' => $order->owner->name,
            ],
            'items' => $order->items->map(fn (OrderItem $item): array => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $item->name,
                'product_code' => $item->product_code,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'amount' => $item->amount,
            ])->values()->all(),
            'created_at' => $order->created_at->toIso8601String(),
            'can' => $this->orderAbilities($order),
        ];
    }

    /**
     * 表示用の `can`。権限に加えて、請求前（受注済み）の受注だけを true にする。
     *
     * @return array<string, bool>
     */
    private function orderAbilities(Order $order): array
    {
        $can = $this->abilities($order, ['cancel', 'createInvoice']);
        $can['cancel'] = $can['cancel'] && $order->isOrdered();
        $can['createInvoice'] = $can['createInvoice'] && $order->isOrdered();

        return $can;
    }
}
