<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;

/**
 * 商品の作成・更新に共通の入力ルール。在庫数は受け取らない。
 */
abstract class SaveProductRequest extends FormRequest
{
    /**
     * @param  list<mixed>  $codeRules  商品コードの一意の検証（更新では自分自身を除く）
     * @return array<string, list<mixed>>
     */
    protected function commonRules(array $codeRules): array
    {
        return [
            'code' => ['required', 'string', 'max:50', ...$codeRules],
            'name' => ['required', 'string', 'max:100'],
            'unit_price' => ['required', 'integer', 'min:0', 'max:99999999'],
            'reorder_point' => ['required', 'integer', 'min:0', 'max:999999'],
            'memo' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'code' => '商品コード',
            'name' => '商品名',
            'unit_price' => '単価',
            'reorder_point' => '発注点',
            'memo' => 'メモ',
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
            'string' => ':attributeの形式が正しくありません',
            'integer' => ':attributeは整数で入力してください',
            'unique' => 'この:attributeは既に使われています',
            'min' => ':attributeは:min以上で入力してください',
            'max' => ':attributeは:max以下で入力してください',
            'code.max' => ':attributeは:max文字以内で入力してください',
            'name.max' => ':attributeは:max文字以内で入力してください',
            'memo.max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'code' => (string) $this->validated('code'),
            'name' => (string) $this->validated('name'),
            'unit_price' => (int) $this->validated('unit_price'),
            'reorder_point' => (int) $this->validated('reorder_point'),
            'memo' => $this->validated('memo'),
        ];
    }
}
