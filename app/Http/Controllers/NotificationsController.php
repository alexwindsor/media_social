<?php

namespace App\Http\Controllers;

use App\Models\Shout;
use App\Models\User;
use Inertia\Inertia;

class NotificationsController extends Controller
{

    public function getUnreadNotifications()
    {

        $notifications = auth()->user()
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
            });

        // mark all unread notifications as read
        auth()->user()->unreadNotifications->markAsRead();
        User::whereKey(auth()->id())->update(['notifications_count' => 0]);

        return $notifications;
    }

    public function show()
    {
        // get all the unread notifications
        $unread_notifications = auth()->user()
            ->unreadNotifications()
            ->latest()
            ->get();

        $unread_count = count($unread_notifications);

        // if there are less than 30 unread notifications, get the most recent read notifications so that we have no more than 5 notifications altogether
        $num_of_read_notifications = 30 - $unread_count;

        $read_notifications = collect();

        if ($num_of_read_notifications > 0) {
            $read_notifications = auth()->user()
                ->readNotifications()
                ->latest()
                ->take($num_of_read_notifications)
                ->get();
        }

        // combine read and unread notifications
        $notifications = $unread_notifications->concat($read_notifications);

        // make an array that contains just the columns we need
        $notifications = $notifications->map(function ($notification) {
            return [
                'id' => $notification->id,
                'type' => substr($notification->type, 18, -12),
                'data' => $notification->data,
                'read_at' => (bool)$notification->read_at,
                'created_at' => $notification->created_at,
            ];
        })->values()->toArray();

        // mark all unread notifications as read
        auth()->user()->unreadNotifications->markAsRead();

        User::whereKey(auth()->id())->update(['notifications_count' => 0]);

        return Inertia::render('Notifications', [
            'notifications' => $notifications
        ]);
    }


    public function markAsUnread() :void
    {

        $field = request()->validate(['id' => ['required', 'uuid']]);

        auth()->user()
            ->notifications()
            ->find($field['id'])
            ->markAsUnread();

        User::where('id', auth()->id())->increment('notifications_count');
    }

}
