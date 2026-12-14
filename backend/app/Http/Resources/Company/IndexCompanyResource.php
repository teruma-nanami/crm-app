<?php

namespace App\Http\Resources\Company;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndexCompanyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Company $company */
        $company = $this->resource;

        return [
            'id' => $company->id,
            'name' => $company->name,
            'status' => $company->status->value,
            'industry' => $company->industry,
            'phone' => $company->phone,
            'owner' => [
                'id' => $company->owner->id,
                'name' => $company->owner->name,
            ],
            'archived_at' => $company->archived_at?->toIso8601String(),
            'updated_at' => $company->updated_at->toIso8601String(),
        ];
    }
}
