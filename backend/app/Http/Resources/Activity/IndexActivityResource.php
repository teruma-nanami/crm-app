<?php

namespace App\Http\Resources\Activity;

use App\Http\Resources\Concerns\WithAbilities;
use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 活動メモの1件。一覧の行と、作成・更新の応答で共通。
 */
class IndexActivityResource extends JsonResource
{
    use WithAbilities;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Activity $activity */
        $activity = $this->resource;

        return [
            'id' => $activity->id,
            'company_id' => $activity->company_id,
            'type' => $activity->type->value,
            'occurred_at' => $activity->occurred_at->toIso8601String(),
            'content' => $activity->content,
            'user' => [
                'id' => $activity->user->id,
                'name' => $activity->user->name,
            ],
            'contact' => $activity->contact === null ? null : [
                'id' => $activity->contact->id,
                'name' => $activity->contact->name,
            ],
            'deal' => $activity->deal === null ? null : [
                'id' => $activity->deal->id,
                'name' => $activity->deal->name,
            ],
            'lock_version' => $activity->lock_version,
            'can' => $this->abilities($activity, ['update', 'delete']),
        ];
    }
}
