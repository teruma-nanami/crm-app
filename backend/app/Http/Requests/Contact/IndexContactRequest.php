<?php

namespace App\Http\Requests\Contact;

use App\Models\Contact;
use Illuminate\Foundation\Http\FormRequest;

class IndexContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Contact::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'q' => ['string', 'max:100'],
            'company_id' => ['bail', 'string', 'size:26'],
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
            'company_id' => '企業',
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
            'size' => ':attributeの形式が正しくありません',
            'min' => ':attributeの形式が正しくありません',
            'max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    /**
     * @return array{q?: string, company_id?: string, include_archived?: bool}
     */
    public function filters(): array
    {
        $filters = [];
        foreach (['q', 'company_id'] as $key) {
            if ($this->filled($key)) {
                $filters[$key] = (string) $this->validated($key);
            }
        }
        if ($this->filled('include_archived')) {
            $filters['include_archived'] = $this->boolean('include_archived');
        }

        return $filters;
    }
}
