<?php

namespace App\Http\Resources\Department;

use App\Http\Resources\Concerns\WithAbilities;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndexDepartmentResource extends JsonResource
{
    use WithAbilities;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Department $department */
        $department = $this->resource;
        $can = $this->abilities($department, ['update', 'delete']);
        // 削除は、権限に加えて今の状態（所属ユーザーがいない）でも許される場合だけ true
        $can['delete'] = $can['delete'] && $department->users_count === 0;

        return [
            'id' => $department->id,
            'name' => $department->name,
            'users_count' => $department->users_count,
            'lock_version' => $department->lock_version,
            'can' => $can,
        ];
    }
}
