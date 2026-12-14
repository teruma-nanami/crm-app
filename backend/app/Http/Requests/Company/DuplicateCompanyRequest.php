<?php

namespace App\Http\Requests\Company;

use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;

class DuplicateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Company::class) ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'exclude_id' => ['nullable', 'string', 'size:26'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['name' => '会社名', 'exclude_id' => '除外する企業'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください',
            'string' => ':attributeの形式が正しくありません',
            'size' => ':attributeの形式が正しくありません',
            'max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    public function name(): string
    {
        return (string) $this->validated('name');
    }

    public function excludeId(): ?string
    {
        $id = $this->validated('exclude_id');

        return $id === null ? null : (string) $id;
    }
}
