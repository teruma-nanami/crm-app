<?php

namespace App\Http\Requests\Quote;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * 見積の作成・更新に共通の入力ルール（ADR 8）。金額はサーバーが計算するため、クライアントの値は受け付けない。
 */
abstract class SaveQuoteRequest extends FormRequest
{
    /** 有効期限を省略したときの、発行日からの日数 */
    private const DEFAULT_VALID_DAYS = 30;

    private const ITEMS_MAX = 50;

    private const QUANTITY_MAX = 9999;

    private const UNIT_PRICE_MAX = 99999999;

    private const QUANTITY_MIN = 1;

    /**
     * @return array<string, list<mixed>>
     */
    protected function commonRules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:100'],
            'issue_date' => ['required', 'date_format:Y-m-d'],
            'valid_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:'.self::ITEMS_MAX],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.product_id' => ['nullable', 'bail', 'string', 'size:26', 'exists:products,id'],
            // 自由入力の行（商品を選ばない行）だけ品名が必要。商品の行は商品名を写すため無視する
            'items.*.name' => ['required_without:items.*.product_id', 'nullable', 'string', 'max:100'],
            'items.*.quantity' => ['required', 'integer', 'min:'.self::QUANTITY_MIN, 'max:'.self::QUANTITY_MAX],
            'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:'.self::UNIT_PRICE_MAX],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'deal_id' => '商談',
            'subject' => '件名',
            'issue_date' => '発行日',
            'valid_until' => '有効期限',
            'notes' => '備考',
            'items' => '明細',
            'items.*.id' => '明細',
            'items.*.product_id' => '商品',
            'items.*.name' => '品名',
            'items.*.quantity' => '数量',
            'items.*.unit_price' => '単価',
            'lock_version' => '版',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください',
            'required_without' => ':attributeを入力してください',
            'string' => ':attributeの形式が正しくありません',
            'integer' => ':attributeは整数で入力してください',
            'array' => ':attributeの形式が正しくありません',
            'date_format' => ':attributeの形式が正しくありません',
            'exists' => '選択した:attributeが見つかりません',
            'size' => ':attributeの形式が正しくありません',
            'min' => ':attributeの形式が正しくありません',
            'max' => ':attributeは:max文字以内で入力してください',
            'valid_until.after_or_equal' => '有効期限は発行日以降にしてください',
            'items.min' => '明細は1行以上入力してください',
            'items.max' => '明細は'.self::ITEMS_MAX.'行以内で入力してください',
            'items.*.quantity.min' => '数量は'.self::QUANTITY_MIN.'以上で入力してください',
            'items.*.quantity.max' => '数量は'.number_format(self::QUANTITY_MAX).'以下で入力してください',
            'items.*.unit_price.min' => '単価は0以上で入力してください',
            'items.*.unit_price.max' => '単価は'.number_format(self::UNIT_PRICE_MAX).'以下で入力してください',
        ];
    }

    /**
     * Action に渡す値。有効期限を省略したときは、発行日の30日後にする。
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $issueDate = (string) $this->validated('issue_date');
        $validUntil = $this->validated('valid_until')
            ?? Carbon::parse($issueDate)->addDays(self::DEFAULT_VALID_DAYS)->toDateString();

        $items = [];
        foreach ((array) $this->validated('items') as $item) {
            $items[] = [
                'id' => isset($item['id']) ? (int) $item['id'] : null,
                'product_id' => isset($item['product_id']) ? (string) $item['product_id'] : null,
                'name' => isset($item['name']) ? (string) $item['name'] : null,
                'quantity' => (int) $item['quantity'],
                'unit_price' => (int) $item['unit_price'],
            ];
        }

        return [
            'subject' => (string) $this->validated('subject'),
            'issue_date' => $issueDate,
            'valid_until' => (string) $validUntil,
            'notes' => $this->validated('notes'),
            'items' => $items,
        ];
    }
}
