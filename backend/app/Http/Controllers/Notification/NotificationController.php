<?php

namespace App\Http\Controllers\Notification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\IndexNotificationRequest;
use App\Http\Resources\Notification\IndexNotificationResource;
use App\Interfaces\Repositories\AppNotificationRepositoryInterface;
use App\UseCases\Notification\MarkAllNotificationsReadAction;
use App\UseCases\Notification\MarkNotificationReadAction;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    public function index(IndexNotificationRequest $request, AppNotificationRepositoryInterface $notifications): AnonymousResourceCollection
    {
        return IndexNotificationResource::collection(
            $notifications->paginateForUser((string) $request->user()?->id, $request->unreadOnly()),
        );
    }

    public function read(Request $request, int $notification, MarkNotificationReadAction $action): Response
    {
        $action((string) $request->user()?->id, $notification);

        return response()->noContent();
    }

    public function readAll(Request $request, MarkAllNotificationsReadAction $action): Response
    {
        $action((string) $request->user()?->id);

        return response()->noContent();
    }
}
