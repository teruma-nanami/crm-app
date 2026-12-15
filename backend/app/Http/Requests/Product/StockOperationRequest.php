<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 入庫・棚卸しに共通の入力。数量の下限（入庫は1、棚卸しは0）だけが違う。
 */
abstract class StockOperationRequest extends FormRequest
{
    /** 数量の上限（在庫数の上限） */
    private const MAX_QUANTITY = 999999;

    /** 権限の判定に使う操作名（Policy のメソッド） */
    abstract protected function ability(): string;

    /** 数量の下限 */
    abstract protected function minQuantity(): int;

    /**
     * 入力検証より先に 403 にする。最終判定は、行ロック後の Action が行う（R1-006）。
     */
    public function authorize(): bool
    {
        $target = $this->route('product');

        return $target !== null && ($this->user()?->can($this->ability(), $target) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:'.$this->minQuantity(), 'max:'.self::MAX_QUANTITY],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['quantity' => '数量', 'note' => '理由'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください',
            'integer' => ':attributeは整数で入力してください',
            'string' => ':attributeの形式が正しくありません',
            'quantity.min' => ':attributeは:min以上で入力してください',
            'quantity.max' => ':attributeは:max以下で入力してください',
            'note.max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    public function quantity(): int
    {
        return (int) $this->validated('quantity');
    }

    public function note(): ?string
    {
        $note = $this->validated('note');

        return $note === null ? null : (string) $note;
    }
}
