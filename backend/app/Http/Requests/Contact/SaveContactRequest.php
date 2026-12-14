<?php

namespace App\Http\Requests\Contact;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 担当者の作成・更新に共通の入力ルール。所属企業は作成のときだけ受け取る。
 */
abstract class SaveContactRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    protected function commonRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'department' => ['nullable', 'string', 'max:50'],
            'title' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'memo' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'company_id' => '所属企業',
            'name' => '氏名',
            'department' => '部署',
            'title' => '役職',
            'email' => 'メールアドレス',
            'phone' => '電話',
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
            'email' => ':attributeの形式が正しくありません',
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
        return [
            'name' => (string) $this->validated('name'),
            'department' => $this->validated('department'),
            'title' => $this->validated('title'),
            'email' => $this->validated('email'),
            'phone' => $this->validated('phone'),
            'memo' => $this->validated('memo'),
        ];
    }
}
