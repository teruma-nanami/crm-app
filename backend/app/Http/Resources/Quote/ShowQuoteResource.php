<?php

namespace App\Http\Resources\Quote;

use App\Enums\QuoteStatus;
use App\Http\Resources\Concerns\WithAbilities;
use App\Models\Quote;
use App\Models\QuoteItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShowQuoteResource extends JsonResource
{
    use WithAbilities;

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
            'base_number' => $quote->base_number,
            'version' => $quote->version,
            'status' => $quote->status->value,
            'subject' => $quote->subject,
            'issue_date' => $quote->issue_date->toDateString(),
            'valid_until' => $quote->valid_until->toDateString(),
            'is_expired' => $quote->isExpired(),
            'notes' => $quote->notes,
            'subtotal' => $quote->subtotal,
            'tax_rate' => $quote->tax_rate,
            'tax_amount' => $quote->tax_amount,
            'total' => $quote->total,
            'customer' => [
                'name' => $quote->customer_name,
                'postal_code' => $quote->customer_postal_code,
                'address' => $quote->customer_address,
            ],
            'issuer' => $quote->issuer_snapshot,
            'deal' => [
                'id' => $quote->deal->id,
                'name' => $quote->deal->name,
                'stage' => $quote->deal->stage->value,
            ],
            'company' => [
                'id' => $quote->company->id,
                'name' => $quote->company->name,
            ],
            'owner' => [
                'id' => $quote->owner->id,
                'name' => $quote->owner->name,
            ],
            'items' => $quote->items->map(fn (QuoteItem $item): array => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $item->name,
                'product_code' => $item->product_code,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'amount' => $item->amount,
            ])->values()->all(),
            'order' => $quote->order === null ? null : [
                'id' => $quote->order->id,
                'number' => $quote->order->number,
            ],
            'versions' => $quote->getRelation('versions')->map(fn (Quote $version): array => [
                'id' => $version->id,
                'number' => $version->number,
                'version' => $version->version,
                'status' => $version->status->value,
            ])->values()->all(),
            'lock_version' => $quote->lock_version,
            'updated_at' => $quote->updated_at->toIso8601String(),
            'can' => $this->quoteAbilities($quote),
        ];
    }

    /**
     * 表示用の `can`。権限に加えて、今の見積と商談の状態で許される操作だけを true にする。
     *
     * @return array<string, bool>
     */
    private function quoteAbilities(Quote $quote): array
    {
        $can = $this->abilities($quote, ['update', 'delete', 'submit', 'revise', 'order', 'pdf']);

        $dealIsOpen = $quote->deal->isOpen();
        $can['update'] = $can['update'] && $quote->isDraft() && $dealIsOpen;
        $can['delete'] = $can['delete'] && $quote->isDraft();
        $can['submit'] = $can['submit'] && $quote->isDraft() && $dealIsOpen;
        $can['revise'] = $can['revise'] && $quote->status === QuoteStatus::Submitted && $dealIsOpen;
        $can['order'] = $can['order'] && $quote->status === QuoteStatus::Submitted && $dealIsOpen;

        return $can;
    }
}
