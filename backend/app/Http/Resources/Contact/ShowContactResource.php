<?php

namespace App\Http\Resources\Contact;

use App\Http\Resources\Activity\IndexActivityResource;
use App\Http\Resources\Concerns\WithAbilities;
use App\Http\Resources\Deal\IndexDealResource;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShowContactResource extends JsonResource
{
    use WithAbilities;

    /**
     * 関連する商談・活動メモは、直近の分だけ載せる。
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Contact $contact */
        $contact = $this->resource;

        $can = $this->abilities($contact, ['update', 'delete', 'archive', 'unarchive']);
        // 表示用の `can` は、権限に加えて今の状態で許される操作だけを true にする
        $can['archive'] = $can['archive'] && ! $contact->isArchived();
        $can['unarchive'] = $can['unarchive'] && $contact->isArchived();

        return [
            'id' => $contact->id,
            'name' => $contact->name,
            'department' => $contact->department,
            'title' => $contact->title,
            'email' => $contact->email,
            'phone' => $contact->phone,
            'memo' => $contact->memo,
            'company' => [
                'id' => $contact->company->id,
                'name' => $contact->company->name,
            ],
            'archived_at' => $contact->archived_at?->toIso8601String(),
            'lock_version' => $contact->lock_version,
            'updated_at' => $contact->updated_at->toIso8601String(),
            'deals' => $contact->relationLoaded('deals')
                ? IndexDealResource::collection($contact->deals)->resolve($request)
                : [],
            'activities' => $contact->relationLoaded('activities')
                ? IndexActivityResource::collection($contact->activities)->resolve($request)
                : [],
            'can' => $can,
        ];
    }
}
