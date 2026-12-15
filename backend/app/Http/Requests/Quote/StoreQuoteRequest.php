<?php

namespace App\Http\Requests\Quote;

use App\Enums\UserRole;

class StoreQuoteRequest extends SaveQuoteRequest
{
    /**
     * 営業・管理者だけが作れる。商談の担当かどうかは、商談の行ロック後の Action が最新の担当で判定する（R1-006）。
     */
    public function authorize(): bool
    {
        return in_array($this->user()?->role, [UserRole::Admin, UserRole::Sales], true);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'deal_id' => ['required', 'bail', 'string', 'size:26', 'exists:deals,id'],
            ...$this->commonRules(),
        ];
    }

    public function dealId(): string
    {
        return (string) $this->validated('deal_id');
    }
}
