<?php

namespace App\Http\Requests\Deal;

use App\Models\Deal;

class StoreDealRequest extends SaveDealRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Deal::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->commonRules();
    }
}
