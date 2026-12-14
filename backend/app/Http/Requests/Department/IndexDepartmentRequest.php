<?php

namespace App\Http\Requests\Department;

use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;

class IndexDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Department::class) ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['page' => 'ページ'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'integer' => ':attributeの形式が正しくありません',
            'min' => ':attributeの形式が正しくありません',
        ];
    }
}
