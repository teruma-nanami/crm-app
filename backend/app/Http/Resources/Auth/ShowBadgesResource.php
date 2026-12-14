<?php

namespace App\Http\Resources\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * 画面上部の件数。チャット・通知・タスクを作る Issue（#6 以降）まで固定で0を返す。
 */
class ShowBadgesResource extends JsonResource
{
    /**
     * @return array<string, int>
     */
    public function toArray(Request $request): array
    {
        return [
            'unread_chat' => 0,
            'unread_notifications' => 0,
            'tasks_due' => 0,
        ];
    }
}
