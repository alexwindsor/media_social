<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Events\NotificationCountReset;
use App\Events\NotificationCountUpdated;
use App\Models\Friend;
use App\Models\Shout;
use App\Models\User;
use App\Notifications\MessageNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class MessageController extends Controller
{

    public function index(string $friend_username = null): \Inertia\Response
    {

        $friends = Friend::query()
            ->where(function ($query) {
                $query->where('user_id', auth()->id())
                    ->orWhere('friend_user_id', auth()->id());
            })
            ->where('accepted', true)
            ->join('users', function ($join) {
                $join->on('users.id', '=', 'friends.user_id')
                    ->orOn('users.id', '=', 'friends.friend_user_id');
            })
            ->where('users.id', '!=', auth()->id())
            ->orderBy('users.username')
            ->get([
                'users.id',
                'users.username',
            ]);

        return Inertia::render('Messages', [
            'friends' => $friends,
            'friend_username' => $friend_username
        ]);



    }


    public function send(): void
    {
        $fields = request()->validate([
            'friend_id' => ['required', 'integer', 'min:1'],
            'message' => ['required', 'string', 'min:1']
            ]);

        $recipient = new User();
        $recipient->setAttribute('id', $fields['friend_id']);
        $recipient->exists = true;

        $notificationId = (string) Str::uuid();

        // make the message notification
        $recipient->notify(new MessageNotification(['id' => $notificationId, 'message' => $fields['message']]));



        // broadcast message to recipient
        broadcast(new MessageSent($recipient->id, $notificationId, auth()->id(), auth()->user()->username, $fields['message']));
        // broadcast message to sender
        broadcast(new MessageSent(auth()->id(), $notificationId, auth()->id(), auth()->user()->username, $fields['message']));

        // increment the unread notification count of the recipient
        User::where('id', $recipient->id)->increment('notifications_count');
        broadcast(new NotificationCountUpdated($recipient->id, true));

    }


    public function retrieve(string $friend_id): \Illuminate\Support\Collection
    {

        $authId = auth()->id();

        return DB::table('notifications')
            ->where('type', MessageNotification::class)
            ->where(function ($query) use ($friend_id, $authId) {
                $query
                    ->where(function ($query) use ($friend_id, $authId) {
                        $query->where('notifiable_id', $authId)
                            ->where('data->sender_id', $friend_id);
                    })
                    ->orWhere(function ($query) use ($friend_id, $authId) {
                        $query->where('notifiable_id', $friend_id)
                            ->where('data->sender_id', $authId);
                    });
            })
            ->orderBy('created_at', 'asc')
            ->get(['id', 'data', 'created_at'])
            ->map(function ($notification) {
                $notification->data = json_decode($notification->data);
                return $notification;
            });

    }


}
