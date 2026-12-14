<?php

namespace App\Http\Requests\Deal;

use App\Enums\DealStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeDealStageRequest extends FormRequest
{
    /**
     * 入力検証より先に 403 にする。最終判定は、行ロック後の Action が行う（R1-006）。
     */
    public function authorize(): bool
    {
        $target = $this->route('deal');

        return $target !== null && ($this->user()?->can('changeStage', $target) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'stage' => ['required', 'integer', Rule::in(DealStage::openValues())],
            'lock_version' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['stage' => 'ステージ', 'lock_version' => '版'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attributeを入力してください',
            'integer' => ':attributeの形式が正しくありません',
            'in' => ':attributeの値が正しくありません',
            'min' => ':attributeの形式が正しくありません',
        ];
    }

    public function stage(): DealStage
    {
        return DealStage::from((int) $this->validated('stage'));
    }

    public function lockVersion(): int
    {
        return (int) $this->validated('lock_version');
    }
}
