<?php

namespace App\Interfaces\Repositories;

use App\Models\CompanySetting;
use Illuminate\Database\Eloquent\Model;

interface CompanySettingRepositoryInterface
{
    /**
     * 自社情報（1行）を取る。
     */
    public function current(): CompanySetting;

    /**
     * 行ロック（`lockForUpdate`）をかけて最新の行を取り直す。トランザクション内で使う。
     */
    public function lock(): CompanySetting;

    /**
     * 楽観ロックつきの更新。更新後の行を返す。版が違えば ConflictException。
     *
     * @param  CompanySetting  $model
     * @param  array<string, mixed>  $attributes
     * @return CompanySetting
     */
    public function updateWithLockVersion(Model $model, int $expectedVersion, array $attributes): Model;

    /**
     * 帳票に写す、今の自社情報（見積・受注・請求の `issuer_snapshot`）。
     *
     * @return array{name: string, postal_code: string|null, address: string|null, phone: string|null, invoice_registration_number: string|null, bank_account: string|null}
     */
    public function issuerSnapshot(): array;
}
