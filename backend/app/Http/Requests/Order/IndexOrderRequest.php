<?php

namespace App\Http\Requests\Order;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * 受注の一覧と、企業詳細の「受注」タブで共通の絞り込み。
 */
class IndexOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Order::class) ?? false;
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
            'status' => ['integer', Rule::enum(OrderStatus::class)],
            'owner_id' => ['bail', 'string', 'size:26'],
            'company_id' => ['bail', 'string', 'size:26'],
            'ordered_from' => ['date_format:Y-m-d'],
            'ordered_to' => ['date_format:Y-m-d', 'after_or_equal:ordered_from'],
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
            'ordered_from' => '受注日の開始',
            'ordered_to' => '受注日の終了',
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
            'enum' => ':attributeの値が正しくありません',
            'size' => ':attributeの形式が正しくありません',
            'min' => ':attributeの形式が正しくありません',
            'date_format' => ':attributeの形式が正しくありません',
            'after_or_equal' => ':attributeは受注日の開始以降の日付にしてください',
            'max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    /**
     * @return array{q?: string, status?: int, owner_id?: string, company_id?: string, ordered_from?: string, ordered_to?: string}
     */
    public function filters(): array
    {
        $filters = [];
        foreach (['q', 'owner_id', 'company_id', 'ordered_from', 'ordered_to'] as $key) {
            if ($this->filled($key)) {
                $filters[$key] = (string) $this->validated($key);
            }
        }
        if ($this->filled('status')) {
            $filters['status'] = (int) $this->validated('status');
        }

        return $filters;
    }

    public function sort(): ?string
    {
        return $this->filled('sort') ? (string) $this->validated('sort') : null;
    }
}
