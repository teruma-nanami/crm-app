<?php

namespace App\Http\Resources\AuditLog;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IndexAuditLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var AuditLog $log */
        $log = $this->resource;

        return [
            'id' => $log->id,
            'action' => $log->action->value,
            'user' => $log->user === null ? null : [
                'id' => $log->user->id,
                'name' => $log->user->name,
            ],
            'auditable_type' => $log->auditable_type,
            'auditable_id' => $log->auditable_id,
            'before' => $log->before,
            'after' => $log->after,
            'created_at' => $log->created_at->toIso8601String(),
        ];
    }
}
