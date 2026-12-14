<?php

namespace App\Http\Requests\Company;

use App\Enums\CompanyStatus;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 企業の作成・更新に共通の入力ルール。
 */
abstract class SaveCompanyRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    protected function commonRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'industry' => ['nullable', 'string', 'max:50'],
            'postal_code' => ['nullable', 'string', 'max:8'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'website' => ['nullable', 'string', 'url', 'max:255'],
            'status' => ['required', 'integer', Rule::enum(CompanyStatus::class)],
            'owner_id' => [
                'nullable', 'bail', 'string', 'size:26',
                // 担当営業は、有効な管理者・営業だけ
                Rule::exists('users', 'id')
                    ->where('is_active', true)
                    ->whereIn('role', [UserRole::Admin->value, UserRole::Sales->value]),
            ],
            'memo' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => '会社名',
            'industry' => '業種',
            'postal_code' => '郵便番号',
            'address' => '住所',
            'phone' => '電話',
            'website' => 'Webサイト',
            'status' => '区分',
            'owner_id' => '担当営業',
            'memo' => 'メモ',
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
            'enum' => ':attributeの値が正しくありません',
            'url' => ':attributeの形式が正しくありません',
            'exists' => '選択した:attributeが見つかりません',
            'owner_id.exists' => '担当営業には有効な管理者・営業を選んでください',
            'size' => ':attributeの形式が正しくありません',
            'min' => ':attributeの形式が正しくありません',
            'max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    /**
     * Action に渡す値。`owner_id` は未指定なら入れない（作成は自分、更新は据え置き）。
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $attributes = [
            'name' => (string) $this->validated('name'),
            'industry' => $this->validated('industry'),
            'postal_code' => $this->validated('postal_code'),
            'address' => $this->validated('address'),
            'phone' => $this->validated('phone'),
            'website' => $this->validated('website'),
            'status' => CompanyStatus::from((int) $this->validated('status')),
            'memo' => $this->validated('memo'),
        ];

        $ownerId = $this->validated('owner_id');
        if ($ownerId !== null) {
            $attributes['owner_id'] = (string) $ownerId;
        }

        return $attributes;
    }
}
