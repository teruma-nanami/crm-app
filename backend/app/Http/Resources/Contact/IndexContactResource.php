<?php

namespace App\Http\Resources\Contact;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndexContactResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Contact $contact */
        $contact = $this->resource;

        return [
            'id' => $contact->id,
            'name' => $contact->name,
            'department' => $contact->department,
            'title' => $contact->title,
            'email' => $contact->email,
            'phone' => $contact->phone,
            'company' => [
                'id' => $contact->company->id,
                'name' => $contact->company->name,
            ],
            'archived_at' => $contact->archived_at?->toIso8601String(),
        ];
    }
}
