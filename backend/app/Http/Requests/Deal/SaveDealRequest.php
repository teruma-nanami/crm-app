<?php

namespace App\Http\Requests\Deal;

use App\Enums\DealStage;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 商談の作成・更新に共通の入力ルール。
 */
abstract class SaveDealRequest extends FormRequest
{
    /** 見込み金額の上限（ADR 8） */
    private const AMOUNT_MAX = 999999999;

    /**
     * @return array<string, list<mixed>>
     */
    protected function commonRules(): array
    {
        return [
            'company_id' => ['required', 'bail', 'string', 'size:26', 'exists:companies,id'],
            'contact_id' => ['nullable', 'bail', 'string', 'size:26', 'exists:contacts,id'],
            'owner_id' => [
                'nullable', 'bail', 'string', 'size:26',
                // 担当営業は、有効な管理者・営業だけ
                Rule::exists('users', 'id')
                    ->where('is_active', true)
                    ->whereIn('role', [UserRole::Admin->value, UserRole::Sales->value]),
            ],
            'name' => ['required', 'string', 'max:100'],
            'amount' => ['nullable', 'integer', 'min:0', 'max:'.self::AMOUNT_MAX],
            'expected_close_date' => ['nullable', 'date_format:Y-m-d'],
            // 受注は見積からだけ、失注は「失注にする」からだけ。登録・編集で選べるのは初回接触〜交渉
            'stage' => ['required', 'integer', Rule::in(DealStage::openValues())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'company_id' => '企業',
            'contact_id' => '担当者',
            'owner_id' => '担当営業',
            'name' => '商談名',
            'amount' => '見込み金額',
            'expected_close_date' => '受注予定日',
            'stage' => 'ステージ',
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
            'integer' => ':attributeは整数で入力してください',
            'date_format' => ':attributeの形式が正しくありません',
            'in' => ':attributeの値が正しくありません',
            'exists' => '選択した:attributeが見つかりません',
            'owner_id.exists' => '担当営業には有効な管理者・営業を選んでください',
            'size' => ':attributeの形式が正しくありません',
            'amount.min' => ':attributeは0以上で入力してください',
            'amount.max' => ':attributeは999,999,999以下で入力してください',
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
        $contactId = $this->validated('contact_id');

        $attributes = [
            'company_id' => (string) $this->validated('company_id'),
            'contact_id' => $contactId === null ? null : (string) $contactId,
            'name' => (string) $this->validated('name'),
            'amount' => (int) ($this->validated('amount') ?? 0),
            'expected_close_date' => $this->validated('expected_close_date'),
            'stage' => DealStage::from((int) $this->validated('stage')),
        ];

        $ownerId = $this->validated('owner_id');
        if ($ownerId !== null) {
            $attributes['owner_id'] = (string) $ownerId;
        }

        return $attributes;
    }
}
