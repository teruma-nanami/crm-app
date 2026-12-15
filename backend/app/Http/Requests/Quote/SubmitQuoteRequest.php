<?php

namespace App\Http\Requests\Quote;

use Illuminate\Foundation\Http\FormRequest;

class SubmitQuoteRequest extends FormRequest
{
    /**
     * 入力検証より先に 403 にする。最終判定は、行ロック後の Action が最新の担当で行う（R1-006）。
     */
    public function authorize(): bool
    {
        $target = $this->route('quote');

        return $target !== null && ($this->user()?->can('submit', $target) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['lock_version' => ['required', 'integer', 'min:0']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['lock_version' => '版'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください',
            'integer' => ':attributeの形式が正しくありません',
            'min' => ':attributeの形式が正しくありません',
        ];
    }

    public function lockVersion(): int
    {
        return (int) $this->validated('lock_version');
    }
}
