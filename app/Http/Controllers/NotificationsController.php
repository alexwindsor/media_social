<?php

namespace App\Http\Controllers;

use App\Events\NotificationCountReset;
use App\Events\NotificationCountUpdated;
use App\Models\Shout;
use App\Models\User;
use Inertia\Inertia;

class NotificationsController extends Controller
{

    public function getAllNotifications(): \Inertia\Response | array
    {
        // get all the unread notifications
        $unread_notifications = auth()->user()
            ->unreadNotifications()
            ->latest()
            ->get();

        // get all the read notifications
        $read_notifications = collect();
        $read_notifications = auth()->user()
            ->readNotifications()
            ->latest()
            ->get();

        // combine read and unread notifications
        $notifications = $unread_notifications->concat($read_notifications);

        // make an array that contains just the columns we need
        $notifications = $notifications->map(function ($notification) {
            return [
                'id' => $notification->id,
                'type' => substr($notification->type, 18, -12),
                'data' => $notification->data,
                'unread' => ! $notification->read_at,
                'created_at' => $notification->created_at,
            ];
        })->values()->toArray();

        // mark all unread notifications as read
        $this->markAllNotificationsAsRead();

        if (request()->expectsJson()) return $notifications;

        // this is loading the Notifications view with the notifications as a prop
        // we also need to send a broadcast to the notifications widget to set the unread count to 0 in case it is open in another tab
        broadcast(new NotificationCountReset(auth()->id()));

        return Inertia::render('Notifications', [
            'notifications' => $notifications
        ]);
    }

    public function getUnreadNotifications()
    {
        $unread_notifications = auth()->user()
            ->unreadNotifications()
            ->latest()
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => substr($notification->type, 18, -12),
                    'data' => $notification->data,
                    'created_at' => $notification->created_at,
                ];
            })->values()->all();

        // mark all unread notifications as read
        $this->markAllNotificationsAsRead();

        return $unread_notifications;
    }

    public function getFirstUnreadNotification(): array
    {
        $notification = auth()->user()
            ->unreadNotifications()
            ->latest()
            ->first();

        $notification = [
            'id' => $notification->id,
            'type' => substr($notification->type, 18, -12),
            'data' => $notification->data,
            'created_at' => $notification->created_at,
        ];

        // mark all unread notifications as read
        $this->markAllNotificationsAsRead();

        return $notification;
    }

    private function markAllNotificationsAsRead() : void
    {
        auth()->user()->unreadNotifications->markAsRead();
        User::whereKey(auth()->id())->update(['notifications_count' => 0]);
    }


    public function markAsUnread() :void
    {
        $field = request()->validate(['id' => ['required', 'uuid']]);

        $notification = auth()->user()
            ->notifications()
            ->find($field['id']);

        if ($notification) {
            $notification->markAsUnread();
            User::where('id', auth()->id())->increment('notifications_count');
            // broadcast to the notification widget that the count needs to be incremented
            // broadcast(new NotificationCountUpdated(auth()->id(), true));
        }
    }

}
