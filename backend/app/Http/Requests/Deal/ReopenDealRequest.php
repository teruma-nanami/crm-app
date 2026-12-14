<?php

namespace App\Http\Requests\Deal;

use App\Enums\DealStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReopenDealRequest extends FormRequest
{
    /**
     * 入力検証より先に 403 にする（管理者だけ）。
     */
    public function authorize(): bool
    {
        $target = $this->route('deal');

        return $target !== null && ($this->user()?->can('reopen', $target) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'stage' => ['required', 'integer', Rule::in(DealStage::openValues())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['stage' => '戻すステージ'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attributeを選んでください',
            'integer' => ':attributeの値が正しくありません',
            'in' => ':attributeの値が正しくありません',
        ];
    }

    public function stage(): DealStage
    {
        return DealStage::from((int) $this->validated('stage'));
    }
}
