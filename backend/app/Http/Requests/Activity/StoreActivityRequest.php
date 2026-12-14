<?php

namespace App\Http\Requests\Activity;

use App\Models\Activity;

class StoreActivityRequest extends SaveActivityRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Activity::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'company_id' => ['required', 'bail', 'string', 'size:26', 'exists:companies,id'],
            ...$this->commonRules(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return ['company_id' => (string) $this->validated('company_id'), ...parent::payload()];
    }
}
