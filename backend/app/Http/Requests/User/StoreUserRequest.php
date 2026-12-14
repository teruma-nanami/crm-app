<?php

namespace App\Http\Requests\User;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Validation\Rule;

class StoreUserRequest extends SaveUserRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->commonRules(),
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ];
    }

    /**
     * Action に渡す値（ロールは enum、部署は未指定なら null）。
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'name' => (string) $this->validated('name'),
            'email' => (string) $this->validated('email'),
            'password' => (string) $this->validated('password'),
            'role' => UserRole::from((int) $this->validated('role')),
            'department_id' => $this->validated('department_id'),
        ];
    }
}
