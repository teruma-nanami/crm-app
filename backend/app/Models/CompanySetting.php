<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 自社情報。1行だけ（id = 1）で、行は BaseDataSeeder が入れる。
 *
 * @property int $id
 * @property string $name
 * @property string|null $postal_code
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $invoice_registration_number
 * @property string|null $bank_account
 * @property int $lock_version
 */
class CompanySetting extends Model
{
    /** 自社情報の行の id */
    public const ID = 1;

    public $incrementing = false;

    /**
     * 一括代入を許可する属性。
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'postal_code',
        'address',
        'phone',
        'invoice_registration_number',
        'bank_account',
    ];

    /**
     * 属性のキャスト。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lock_version' => 'integer',
        ];
    }
}
