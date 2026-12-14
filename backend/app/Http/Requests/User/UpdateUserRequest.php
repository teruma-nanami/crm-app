<?php

namespace App\Http\Requests\User;

use App\Enums\UserRole;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends SaveUserRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target !== null && ($this->user()?->can('update', $target) ?? false);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->commonRules(),
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($this->route('user')),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
            'is_active' => ['required', 'boolean'],
            'lock_version' => ['required', 'integer', 'min:0'],
            // PUT は全体更新のため、部署なしも null で明示する
            'department_id' => ['present', 'nullable', 'bail', 'string', 'size:26', 'exists:departments,id'],
        ];
    }

    public function lockVersion(): int
    {
        return (int) $this->validated('lock_version');
    }

    /**
     * Action に渡す値（`password` は未入力なら入れない）。
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $attributes = [
            'name' => (string) $this->validated('name'),
            'email' => (string) $this->validated('email'),
            'role' => UserRole::from((int) $this->validated('role')),
            'department_id' => $this->validated('department_id'),
            'is_active' => $this->boolean('is_active'),
        ];

        $password = $this->validated('password');
        if ($password !== null) {
            $attributes['password'] = (string) $password;
        }

        return $attributes;
    }
}
