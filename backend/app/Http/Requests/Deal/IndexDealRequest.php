<?php

namespace App\Http\Requests\Deal;

use App\Enums\DealStage;
use App\Models\Deal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 商談の表の一覧・ボード・企業詳細のタブで共通の絞り込み。
 * ボードは `stage`・`include_archived`・`page`・`sort` を使わない。
 */
class IndexDealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Deal::class) ?? false;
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
            'stage' => ['integer', Rule::enum(DealStage::class)],
            'owner_id' => ['bail', 'string', 'size:26'],
            'company_id' => ['bail', 'string', 'size:26'],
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
            'stage' => 'ステージ',
            'owner_id' => '担当営業',
            'company_id' => '企業',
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
     * @return array{q?: string, stage?: int, owner_id?: string, company_id?: string, department_id?: string, include_archived?: bool}
     */
    public function filters(): array
    {
        $filters = [];
        foreach (['q', 'owner_id', 'company_id', 'department_id'] as $key) {
            if ($this->filled($key)) {
                $filters[$key] = (string) $this->validated($key);
            }
        }
        if ($this->filled('stage')) {
            $filters['stage'] = (int) $this->validated('stage');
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
