<?php

namespace App\Http\Requests\Department;

use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends SaveDepartmentRequest
{
    public function authorize(): bool
    {
        $department = $this->route('department');

        return $department !== null && ($this->user()?->can('update', $department) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => $this->nameRules(Rule::unique('departments', 'name')->ignore($this->route('department'))),
            'lock_version' => ['required', 'integer', 'min:0'],
        ];
    }

    public function lockVersion(): int
    {
        return (int) $this->validated('lock_version');
    }
}
