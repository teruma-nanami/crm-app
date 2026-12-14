<?php

namespace App\Http\Resources\User;

use App\Http\Resources\Concerns\WithAbilities;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShowUserResource extends JsonResource
{
    use WithAbilities;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role->value,
            'department' => $user->department === null ? null : [
                'id' => $user->department->id,
                'name' => $user->department->name,
            ],
            'is_active' => $user->is_active,
            'lock_version' => $user->lock_version,
            'can' => $this->abilities($user, ['update']),
        ];
    }
}
