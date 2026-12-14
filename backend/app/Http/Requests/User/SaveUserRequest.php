<?php

namespace App\Http\Requests\User;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ユーザーの作成・更新に共通の入力ルール。
 */
abstract class SaveUserRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    protected function commonRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'role' => ['required', 'integer', Rule::enum(UserRole::class)],
            'department_id' => ['nullable', 'bail', 'string', 'size:26', 'exists:departments,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => '氏名',
            'email' => 'メールアドレス',
            'password' => 'パスワード',
            'role' => 'ロール',
            'department_id' => '部署',
            'is_active' => '有効',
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
            'present' => ':attributeを指定してください',
            'string' => ':attributeの形式が正しくありません',
            'integer' => ':attributeの形式が正しくありません',
            'boolean' => ':attributeの形式が正しくありません',
            'enum' => ':attributeの値が正しくありません',
            'email' => ':attributeの形式が正しくありません',
            'exists' => '選択した:attributeが見つかりません',
            'size' => ':attributeの形式が正しくありません',
            'min' => ':attributeは:min文字以上で入力してください',
            'max' => ':attributeは:max文字以内で入力してください',
            'email.unique' => 'このメールアドレスは既に使われています',
        ];
    }
}
