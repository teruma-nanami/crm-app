<?php

namespace App\Http\Requests\CompanySetting;

use App\Models\CompanySetting;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanySettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', new CompanySetting) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'regex:/^\d{3}-\d{4}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'invoice_registration_number' => ['nullable', 'string', 'regex:/^T\d{13}$/'],
            'bank_account' => ['nullable', 'string', 'max:500'],
            'lock_version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => '会社名',
            'postal_code' => '郵便番号',
            'address' => '住所',
            'phone' => '電話番号',
            'invoice_registration_number' => '適格請求書発行事業者の登録番号',
            'bank_account' => '振込先',
            'lock_version' => '版',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください',
            'string' => ':attributeの形式が正しくありません',
            'integer' => ':attributeの形式が正しくありません',
            'min' => ':attributeの形式が正しくありません',
            'max' => ':attributeは:max文字以内で入力してください',
            'postal_code.regex' => '郵便番号は「123-4567」の形式で入力してください',
            'invoice_registration_number.regex' => '登録番号は「T」と13桁の数字（例：T1234567890123）で入力してください',
        ];
    }

    public function lockVersion(): int
    {
        return (int) $this->validated('lock_version');
    }

    /**
     * 更新する項目（版を除く）。
     *
     * @return array<string, mixed>
     */
    public function attributesToSave(): array
    {
        return collect($this->validated())->except('lock_version')->all();
    }
}
