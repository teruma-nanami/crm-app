<?php

namespace App\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 画面上部の件数。チャット・タスクは、それぞれを作る Issue まで固定で0を返す。
 */
class ShowBadgesResource extends JsonResource
{
    /**
     * @return array<string, int>
     */
    public function toArray(Request $request): array
    {
        /** @var array{unread_notifications: int} $counts */
        $counts = $this->resource;

        return [
            'unread_chat' => 0,
            'unread_notifications' => $counts['unread_notifications'],
            'tasks_due' => 0,
        ];
    }
}
