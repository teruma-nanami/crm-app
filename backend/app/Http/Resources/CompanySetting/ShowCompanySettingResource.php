<?php

namespace App\Http\Resources\CompanySetting;

use App\Models\CompanySetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShowCompanySettingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var CompanySetting $setting */
        $setting = $this->resource;

        return [
            'name' => $setting->name,
            'postal_code' => $setting->postal_code,
            'address' => $setting->address,
            'phone' => $setting->phone,
            'invoice_registration_number' => $setting->invoice_registration_number,
            'bank_account' => $setting->bank_account,
            'lock_version' => $setting->lock_version,
        ];
    }
}
