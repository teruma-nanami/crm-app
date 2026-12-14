<?php

namespace App\Http\Requests\Company;

use App\Enums\CompanyStatus;
use App\Models\Company;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Company::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'q' => ['string', 'max:100'],
            'sort' => ['string', 'max:20'],
            'status' => ['integer', Rule::enum(CompanyStatus::class)],
            'industry' => ['string', 'max:50'],
            'owner_id' => ['bail', 'string', 'size:26'],
            'department_id' => ['bail', 'string', 'size:26'],
            'include_archived' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'page' => 'ページ',
            'q' => 'キーワード',
            'sort' => '並び順',
            'status' => '区分',
            'industry' => '業種',
            'owner_id' => '担当営業',
            'department_id' => '部署',
            'include_archived' => 'アーカイブを含む',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'string' => ':attributeの形式が正しくありません',
            'integer' => ':attributeの形式が正しくありません',
            'boolean' => ':attributeの形式が正しくありません',
            'enum' => ':attributeの値が正しくありません',
            'size' => ':attributeの形式が正しくありません',
            'min' => ':attributeの形式が正しくありません',
            'max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    /**
     * @return array{q?: string, status?: int, industry?: string, owner_id?: string, department_id?: string, include_archived?: bool}
     */
    public function filters(): array
    {
        $filters = [];
        foreach (['q', 'industry', 'owner_id', 'department_id'] as $key) {
            if ($this->filled($key)) {
                $filters[$key] = (string) $this->validated($key);
            }
        }
        if ($this->filled('status')) {
            $filters['status'] = (int) $this->validated('status');
        }
        if ($this->filled('include_archived')) {
            $filters['include_archived'] = $this->boolean('include_archived');
        }

        return $filters;
    }

    public function sort(): ?string
    {
        return $this->filled('sort') ? (string) $this->validated('sort') : null;
    }
}
