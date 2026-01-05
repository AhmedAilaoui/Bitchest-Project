<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    private NotificationService $notifs;

    public function __construct(NotificationService $notifs)
    {
        $this->notifs = $notifs;
    }

    public function index(Request $request): JsonResponse
    {
        $notifications = $this->notifs->listFor($request->user());
        return $this->successResponse($notifications, 'Notifications récupérées avec succès');
    }

    public function markAsRead(Request $request, int $id): JsonResponse
    {
        $ok = $this->notifs->markAsRead($request->user(), $id);
        return $this->successResponse(
            ['updated' => $ok],
            $ok ? 'Notification marquée comme lue' : 'Erreur lors de la mise à jour'
        );
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $count = $this->notifs->markAllAsRead($request->user());
        return $this->successResponse(
            ['count' => $count],
            "{$count} notification(s) marquée(s) comme lue(s)"
        );
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = $this->notifs->getUnreadCount($request->user());
        return $this->successResponse(
            ['count' => $count],
            'Nombre de notifications non lues récupéré'
        );
    }
}
