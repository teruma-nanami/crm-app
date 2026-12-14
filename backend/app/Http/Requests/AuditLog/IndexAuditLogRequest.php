<?php

namespace App\Http\Requests\AuditLog;

use App\Models\AuditLog;
use Illuminate\Foundation\Http\FormRequest;

class IndexAuditLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', AuditLog::class) ?? false;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'auditable_type' => ['string', 'max:50'],
            'user_id' => ['bail', 'string', 'size:26'],
            'from' => ['date_format:Y-m-d'],
            'to' => ['date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'page' => 'ページ',
            'auditable_type' => '対象の種類',
            'user_id' => '操作した人',
            'from' => '開始日',
            'to' => '終了日',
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
            'min' => ':attributeの形式が正しくありません',
            'max' => ':attributeの形式が正しくありません',
            'size' => ':attributeの形式が正しくありません',
            'date_format' => ':attributeは YYYY-MM-DD の形式で入力してください',
            'after_or_equal' => '終了日は開始日以降の日付にしてください',
        ];
    }

    /**
     * @return array{auditable_type?: string, user_id?: string, from?: string, to?: string}
     */
    public function filters(): array
    {
        $filters = [];
        foreach (['auditable_type', 'user_id', 'from', 'to'] as $key) {
            if ($this->filled($key)) {
                $filters[$key] = (string) $this->validated($key);
            }
        }

        return $filters;
    }
}
