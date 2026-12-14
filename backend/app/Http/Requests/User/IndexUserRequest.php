<?php

namespace App\Http\Requests\User;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', User::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'q' => ['string', 'max:100'],
            'sort' => ['string', 'max:20'],
            'department_id' => ['bail', 'string', 'size:26'],
            'role' => ['integer', Rule::enum(UserRole::class)],
            'is_active' => ['boolean'],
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
            'department_id' => '部署',
            'role' => 'ロール',
            'is_active' => '有効',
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
            'boolean' => ':attributeの形式が正しくありません',
            'enum' => ':attributeの値が正しくありません',
            'size' => ':attributeの形式が正しくありません',
            'min' => ':attributeの形式が正しくありません',
            'max' => ':attributeは:max文字以内で入力してください',
        ];
    }

    /**
     * @return array{q?: string, department_id?: string, role?: int, is_active?: bool}
     */
    public function filters(): array
    {
        $filters = [];
        if ($this->filled('q')) {
            $filters['q'] = (string) $this->validated('q');
        }
        if ($this->filled('department_id')) {
            $filters['department_id'] = (string) $this->validated('department_id');
        }
        if ($this->filled('role')) {
            $filters['role'] = (int) $this->validated('role');
        }
        if ($this->filled('is_active')) {
            $filters['is_active'] = $this->boolean('is_active');
        }

        return $filters;
    }

    public function sort(): ?string
    {
        return $this->filled('sort') ? (string) $this->validated('sort') : null;
    }
}
