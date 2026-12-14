<?php

namespace App\Http\Requests\Deal;

use App\Enums\LostReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LoseDealRequest extends FormRequest
{
    /** 失注の補足の最大文字数 */
    private const NOTE_MAX_LENGTH = 500;

    /**
     * 入力検証より先に 403 にする。最終判定は、行ロック後の Action が行う（R1-006）。
     */
    public function authorize(): bool
    {
        $target = $this->route('deal');

        return $target !== null && ($this->user()?->can('lose', $target) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'lost_reason' => ['required', 'integer', Rule::enum(LostReason::class)],
            'lost_note' => ['nullable', 'string', 'max:'.self::NOTE_MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['lost_reason' => '失注の理由', 'lost_note' => '補足'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attributeを選んでください',
            'integer' => ':attributeの値が正しくありません',
            'enum' => ':attributeの値が正しくありません',
            'string' => ':attributeの形式が正しくありません',
            'max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    public function reason(): LostReason
    {
        return LostReason::from((int) $this->validated('lost_reason'));
    }

    public function note(): ?string
    {
        $note = $this->validated('lost_note');

        return $note === null ? null : (string) $note;
    }
}
