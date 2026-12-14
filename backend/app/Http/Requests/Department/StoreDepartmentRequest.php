<?php

namespace App\Http\Requests\Department;

use App\Models\Department;
use Illuminate\Validation\Rule;

class StoreDepartmentRequest extends SaveDepartmentRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Department::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => $this->nameRules(Rule::unique('departments', 'name')),
        ];
    }
}
