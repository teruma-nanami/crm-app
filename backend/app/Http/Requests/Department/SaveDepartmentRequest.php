<?php

namespace App\Http\Requests\Department;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Unique;

/**
 * 部署の作成・更新に共通の入力ルールと文言。
 */
abstract class SaveDepartmentRequest extends FormRequest
{
    /**
     * @return list<mixed>
     */
    protected function nameRules(Unique $unique): array
    {
        return ['required', 'string', 'max:50', $unique];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => '部署名',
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
            'name.unique' => 'この部署名は既に使われています',
        ];
    }

    public function name(): string
    {
        return (string) $this->validated('name');
    }
}
