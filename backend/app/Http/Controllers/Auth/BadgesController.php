<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\Auth\ShowBadgesResource;
use App\Interfaces\Repositories\AppNotificationRepositoryInterface;
use Illuminate\Http\Request;

class BadgesController extends Controller
{
    public function __invoke(Request $request, AppNotificationRepositoryInterface $notifications): ShowBadgesResource
    {
        return new ShowBadgesResource([
            'unread_notifications' => $notifications->countUnread((string) $request->user()?->id),
        ]);
    }
}
