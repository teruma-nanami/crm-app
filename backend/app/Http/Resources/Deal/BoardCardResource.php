<?php

namespace App\Http\Resources\Deal;

use App\Http\Resources\Concerns\WithAbilities;
use App\Models\Deal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BoardCardResource extends JsonResource
{
    use WithAbilities;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Deal $deal */
        $deal = $this->resource;

        $can = $this->abilities($deal, ['changeStage']);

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
            'lock_version' => $deal->lock_version,
            'can' => ['changeStage' => $can['changeStage'] && $deal->isOpen()],
        ];
    }
}
