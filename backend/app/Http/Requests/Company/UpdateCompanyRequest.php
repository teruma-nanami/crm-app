<?php

namespace App\Http\Requests\Company;

class UpdateCompanyRequest extends SaveCompanyRequest
{
    /**
     * 入力検証より先に 403 にする。最終判定は、行ロック後の Action が最新の担当営業で行う（R1-006）。
     */
    public function authorize(): bool
    {
        $target = $this->route('company');

        return $target !== null && ($this->user()?->can('update', $target) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->commonRules(),
            'lock_version' => ['required', 'integer', 'min:0'],
        ];
    }

    public function lockVersion(): int
    {
        return (int) $this->validated('lock_version');
    }
}
