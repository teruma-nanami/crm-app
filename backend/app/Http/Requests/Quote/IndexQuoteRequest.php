<?php

namespace App\Http\Requests\Quote;

use App\Enums\QuoteStatus;
use App\Models\Quote;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 見積の一覧と、企業詳細の「見積」タブで共通の絞り込み。
 */
class IndexQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Quote::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'q' => ['string', 'max:100'],
            'sort' => ['string', 'max:30'],
            'status' => ['integer', Rule::enum(QuoteStatus::class)],
            'owner_id' => ['bail', 'string', 'size:26'],
            'company_id' => ['bail', 'string', 'size:26'],
            'include_superseded' => ['boolean'],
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
            'status' => '状態',
            'owner_id' => '担当営業',
            'company_id' => '企業',
            'include_superseded' => '旧版を含む',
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
     * @return array{q?: string, status?: int, owner_id?: string, company_id?: string, include_superseded?: bool}
     */
    public function filters(): array
    {
        $filters = [];
        foreach (['q', 'owner_id', 'company_id'] as $key) {
            if ($this->filled($key)) {
                $filters[$key] = (string) $this->validated($key);
            }
        }
        if ($this->filled('status')) {
            $filters['status'] = (int) $this->validated('status');
        }
        if ($this->filled('include_superseded')) {
            $filters['include_superseded'] = $this->boolean('include_superseded');
        }

        return $filters;
    }

    public function sort(): ?string
    {
        return $this->filled('sort') ? (string) $this->validated('sort') : null;
    }
}
