<?php

namespace App\Http\Requests\Product;

use App\Models\Product;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends SaveProductRequest
{
    /**
     * 入力検証より先に 403 にする。最終判定は、行ロック後の Action が行う（R1-006）。
     */
    public function authorize(): bool
    {
        $target = $this->route('product');

        return $target !== null && ($this->user()?->can('update', $target) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Product $product */
        $product = $this->route('product');

        return [
            ...$this->commonRules([Rule::unique('products', 'code')->ignore($product->id)]),
            'lock_version' => ['required', 'integer', 'min:0'],
        ];
    }

    public function lockVersion(): int
    {
        return (int) $this->validated('lock_version');
    }
}
