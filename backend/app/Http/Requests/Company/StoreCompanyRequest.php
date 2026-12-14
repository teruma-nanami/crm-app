<?php

namespace App\Http\Requests\Company;

use App\Models\Company;

class StoreCompanyRequest extends SaveCompanyRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Company::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->commonRules();
    }
}
