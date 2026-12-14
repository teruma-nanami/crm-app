<?php

namespace App\Http\Requests\Contact;

class UpdateContactRequest extends SaveContactRequest
{
    /**
     * 入力検証より先に 403 にする。最終判定は、行ロック後の Action が最新の担当営業で行う（R1-006）。
     */
    public function authorize(): bool
    {
        $target = $this->route('contact');

        return $target !== null && ($this->user()?->can('update', $target) ?? false);
    }

    /**
     * 所属企業（`company_id`）は受け付けない（送られても検証済みの値に含まれず、無視される）。
     *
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
