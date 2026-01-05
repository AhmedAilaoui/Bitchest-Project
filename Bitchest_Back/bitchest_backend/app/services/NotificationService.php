<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;

class NotificationService
{
    public function listFor(User $user)
    {
        return Notification::where('user_id', $user->id)
            ->latest()
            ->get(['id', 'message', 'is_read', 'created_at']);
    }

    public function markAsRead(User $user, int $id): bool
    {
        $n = Notification::where('id', $id)
            ->where('user_id', $user->id)
            ->first();
        if (!$n) {
            return false;
        }

        $n->is_read = true;
        return $n->save();
    }

    /** utilitaire pour créer une notif */
    public function notify(int $userId, string $message): Notification
    {
        return Notification::create([
            'user_id' => $userId,
            'message' => $message,
            'is_read' => false,
        ]);
    }

    /**
     * Notifier tous les admins
     */
    public function notifyAdmins(string $message): void
    {
        $admins = \App\Models\User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $this->notify($admin->id, $message);
        }
    }

    /**
     * Marquer toutes les notifications comme lues pour un utilisateur
     */
    public function markAllAsRead(User $user): int
    {
        return Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    /**
     * Obtenir le nombre de notifications non lues
     */
    public function getUnreadCount(User $user): int
    {
        return Notification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();
    }
}
