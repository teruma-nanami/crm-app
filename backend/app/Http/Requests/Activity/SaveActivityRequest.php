<?php

namespace App\Http\Requests\Activity;

use App\Enums\ActivityType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 活動メモの作成・更新に共通の入力ルール。企業は作成のときだけ受け取る。
 */
abstract class SaveActivityRequest extends FormRequest
{
    /** 内容の最大文字数 */
    private const CONTENT_MAX_LENGTH = 2000;

    /**
     * @return array<string, list<mixed>>
     */
    protected function commonRules(): array
    {
        return [
            'contact_id' => ['nullable', 'bail', 'string', 'size:26', 'exists:contacts,id'],
            'deal_id' => ['nullable', 'bail', 'string', 'size:26', 'exists:deals,id'],
            'type' => ['required', 'integer', Rule::enum(ActivityType::class)],
            'occurred_at' => ['required', 'date'],
            'content' => ['required', 'string', 'max:'.self::CONTENT_MAX_LENGTH],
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
            'deal_id' => '商談',
            'type' => '種類',
            'occurred_at' => '日時',
            'content' => '内容',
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
            'date' => ':attributeの形式が正しくありません',
            'enum' => ':attributeの値が正しくありません',
            'exists' => '選択した:attributeが見つかりません',
            'size' => ':attributeの形式が正しくありません',
            'min' => ':attributeの形式が正しくありません',
            'max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    /**
     * Action に渡す共通の項目。
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $contactId = $this->validated('contact_id');
        $dealId = $this->validated('deal_id');

        return [
            'contact_id' => $contactId === null ? null : (string) $contactId,
            'deal_id' => $dealId === null ? null : (string) $dealId,
            'type' => ActivityType::from((int) $this->validated('type')),
            'occurred_at' => (string) $this->validated('occurred_at'),
            'content' => (string) $this->validated('content'),
        ];
    }
}
