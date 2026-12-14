<?php

namespace App\Http\Requests\Notification;

use Illuminate\Foundation\Http\FormRequest;

class IndexNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'unread' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'page' => 'ページ',
            'unread' => '未読',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'integer' => ':attributeの形式が正しくありません',
            'min' => ':attributeの形式が正しくありません',
            'boolean' => ':attributeの形式が正しくありません',
        ];
    }

    public function unreadOnly(): bool
    {
        return $this->boolean('unread');
    }
}
