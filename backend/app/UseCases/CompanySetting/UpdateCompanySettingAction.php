<?php

namespace App\UseCases\CompanySetting;

use App\Interfaces\Repositories\CompanySettingRepositoryInterface;
use App\Models\CompanySetting;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateCompanySettingAction
{
    public function __construct(
        private readonly CompanySettingRepositoryInterface $settings,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 版（409）（R1-006）。
     *
     * @param  array<string, mixed>  $attributes
     */
    public function __invoke(int $expectedVersion, array $attributes): CompanySetting
    {
        return DB::transaction(function () use ($expectedVersion, $attributes): CompanySetting {
            $setting = $this->settings->lock();

            Gate::authorize('update', $setting);

            if ($setting->lock_version !== $expectedVersion) {
                throw new ConflictException;
            }

            $before = $this->audit->snapshot($setting);
            $updated = $this->settings->updateWithLockVersion($setting, $expectedVersion, $attributes);
            $this->audit->updated($updated, $before);

            return $updated;
        });
    }
}
