<?php

namespace App\Repositories;

use App\Interfaces\Repositories\CompanySettingRepositoryInterface;
use App\Models\CompanySetting;
use App\Repositories\Concerns\UpdatesWithLockVersion;

class CompanySettingRepository implements CompanySettingRepositoryInterface
{
    use UpdatesWithLockVersion;

    public function current(): CompanySetting
    {
        return CompanySetting::query()->findOrFail(CompanySetting::ID);
    }

    public function lock(): CompanySetting
    {
        return CompanySetting::query()->lockForUpdate()->findOrFail(CompanySetting::ID);
    }

    public function issuerSnapshot(): array
    {
        $setting = $this->current();

        return [
            'name' => $setting->name,
            'postal_code' => $setting->postal_code,
            'address' => $setting->address,
            'phone' => $setting->phone,
            'invoice_registration_number' => $setting->invoice_registration_number,
            'bank_account' => $setting->bank_account,
        ];
    }
}
