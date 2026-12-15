<?php

namespace App\Http\Resources\Company;

use App\Http\Resources\Concerns\WithAbilities;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShowCompanyResource extends JsonResource
{
    use WithAbilities;

    /**
     * 各タブの件数のうち、まだ表がないもの。関連の表を作る Issue（#13〜#15）が、それぞれ実際の件数に置き換える。
     */
    private const TAB_COUNTS = [
        'invoices' => 0,
        'tasks' => 0,
        'inquiries' => 0,
    ];

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Company $company */
        $company = $this->resource;

        $can = $this->abilities($company, ['update', 'delete', 'archive', 'unarchive', 'changeOwner']);
        // 表示用の `can` は、権限に加えて今の状態で許される操作だけを true にする
        $can['archive'] = $can['archive'] && ! $company->isArchived();
        $can['unarchive'] = $can['unarchive'] && $company->isArchived();

        return [
            'id' => $company->id,
            'name' => $company->name,
            'industry' => $company->industry,
            'postal_code' => $company->postal_code,
            'address' => $company->address,
            'phone' => $company->phone,
            'website' => $company->website,
            'status' => $company->status->value,
            'owner' => [
                'id' => $company->owner->id,
                'name' => $company->owner->name,
            ],
            'memo' => $company->memo,
            'archived_at' => $company->archived_at?->toIso8601String(),
            'lock_version' => $company->lock_version,
            'updated_at' => $company->updated_at->toIso8601String(),
            'counts' => [
                'contacts' => $company->contacts_count ?? 0,
                'deals' => $company->deals_count ?? 0,
                'activities' => $company->activities_count ?? 0,
                'quotes' => $company->quotes_count ?? 0,
                'orders' => $company->orders_count ?? 0,
                ...self::TAB_COUNTS,
            ],
            'can' => $can,
        ];
    }
}
