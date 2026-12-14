<?php

namespace App\Http\Resources\Deal;

use App\Enums\DealStage;
use App\Http\Resources\Activity\IndexActivityResource;
use App\Http\Resources\Concerns\WithAbilities;
use App\Models\Deal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShowDealResource extends JsonResource
{
    use WithAbilities;

    /**
     * 見積の一覧・タスクは、それぞれの表を作る Issue（#11・#16）で追加する。活動メモは直近の分だけ載せる。
     *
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
            'contact' => $deal->contact === null ? null : [
                'id' => $deal->contact->id,
                'name' => $deal->contact->name,
            ],
            'owner' => [
                'id' => $deal->owner->id,
                'name' => $deal->owner->name,
            ],
            'amount' => $deal->amount,
            'expected_close_date' => $deal->expected_close_date?->toDateString(),
            'stage' => $deal->stage->value,
            'lost_reason' => $deal->lost_reason?->value,
            'lost_note' => $deal->lost_note,
            'closed_on' => $deal->closed_on?->toDateString(),
            'archived_at' => $deal->archived_at?->toIso8601String(),
            'lock_version' => $deal->lock_version,
            'updated_at' => $deal->updated_at->toIso8601String(),
            'activities' => $deal->relationLoaded('activities')
                ? IndexActivityResource::collection($deal->activities)->resolve($request)
                : [],
            'can' => $this->dealAbilities($deal),
        ];
    }

    /**
     * 表示用の `can`。権限に加えて、今の状態で許される操作だけを true にする。
     *
     * @return array<string, bool>
     */
    private function dealAbilities(Deal $deal): array
    {
        $can = $this->abilities($deal, ['update', 'changeStage', 'lose', 'reopen', 'createQuote', 'archive', 'unarchive', 'delete']);

        $isOpen = $deal->isOpen();
        $can['update'] = $can['update'] && $isOpen;
        $can['changeStage'] = $can['changeStage'] && $isOpen;
        $can['lose'] = $can['lose'] && $isOpen;
        $can['reopen'] = $can['reopen'] && $deal->stage === DealStage::Lost;
        $can['createQuote'] = $can['createQuote'] && $isOpen && ! $deal->isArchived();
        $can['archive'] = $can['archive'] && ! $deal->isArchived();
        $can['unarchive'] = $can['unarchive'] && $deal->isArchived();

        return $can;
    }
}
