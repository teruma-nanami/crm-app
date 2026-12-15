<?php

namespace App\Http\Requests\Product;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class IndexProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Product::class) ?? false;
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
            'low_stock' => ['boolean'],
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
            'low_stock' => '在庫不足だけ',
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
            'min' => ':attributeの形式が正しくありません',
            'max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    /**
     * @return array{q?: string, low_stock?: bool, include_archived?: bool}
     */
    public function filters(): array
    {
        $filters = [];
        if ($this->filled('q')) {
            $filters['q'] = (string) $this->validated('q');
        }
        foreach (['low_stock', 'include_archived'] as $key) {
            if ($this->filled($key)) {
                $filters[$key] = $this->boolean($key);
            }
        }

        return $filters;
    }

    public function sort(): ?string
    {
        return $this->filled('sort') ? (string) $this->validated('sort') : null;
    }
}
