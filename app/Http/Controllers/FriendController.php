<?php

namespace App\Http\Controllers;

use App\Events\FriendRequestAccepted;
use App\Events\FriendRequestCancelled;
use App\Events\FriendRequestReceived;
use App\Events\FriendRequestSent;
use App\Events\NotificationCountReset;
use App\Events\NotificationCountUpdated;
use App\Events\NotificationDeleted;
use App\Events\Unfriended;
use App\Models\Shout;
use App\Models\User;
use App\Notifications\FriendAcceptedNotification;
use App\Notifications\FriendRequestNotification;
use Illuminate\Database\QueryException;
use Illuminate\Notifications\DatabaseNotification;
use App\Services\CheckIfBlockedService;
use App\Models\Friend;
use App\Models\Follow;
use App\Models\Save;

class FriendController extends Controller
{

    public function sendFriendRequest(CheckIfBlockedService $checkIfBlockedService): void
    {

        $fields = request()->validate(['friend_user_id' => ['required', 'integer']]);

        // check that they are not sending a friend request to themselves
        if ($fields['friend_user_id'] === auth()->id()) abort(403);

        // check that they are not blocked
        $checkIfBlockedService->isBlocked($fields['friend_user_id']);

        // try to make a friend request
        try {
            Friend::create([
                'user_id' => auth()->id(),
                'friend_user_id' => $fields['friend_user_id'],
                'accepted' => false
            ]);

            // send notification to user receiving the friend request
            $recipient = new User();
            $recipient->setAttribute('id', $fields['friend_user_id']);
            $recipient->exists = true;

            $recipient->notify(new FriendRequestNotification());
            User::where('id', $fields['friend_user_id'])->increment('notifications_count');
            broadcast(new NotificationCountUpdated($recipient->id, true));

            // broadcast to the shouts and profile pages of both users that the friend request has been sent
            broadcast(new FriendRequestReceived($recipient->id, auth()->id()));
            broadcast(new FriendRequestSent(auth()->id(), $recipient->id));

        }
        catch (QueryException $e) {
            // if 'send friend request' has been clicked when there is already a row, then update the column to make the friend request accepted, if it isn't already
            if ($e->getCode() == 23000) {
                Friend::where('user_id', 2)->where('friend_user_id', 1)
                    ->update([
                        'accepted' => 1,
                    ]);
            }
            // throw error for any reason other that friends row already exists
            else throw $e;
        }

    }

    public function approveFriendRequest(CheckIfBlockedService $checkIfBlockedService): bool
    {
        $fields = request()->validate(['friend_user_id' => ['required', 'integer']]);

        // check that they are not blocked
        $checkIfBlockedService->isBlocked($fields['friend_user_id']);

        $query = Friend::where('user_id', $fields['friend_user_id'])
            ->where('friend_user_id', auth()->id())
            ->where('accepted', false);

        $friend_created = (int) $query->exists();

        if ($friend_created) {
            $query->update(['accepted' => true]);

            $authId = auth()->id();

            // delete any 'follows' row
            Follow::where(function ($query) use ($fields, $authId)  {
                $query->where('user_id', $fields['friend_user_id'])->where('following_user_id', $authId);
            })
                ->orWhere(function ($query) use ($fields, $authId) {
                    $query->where('user_id', $authId)->where('following_user_id', $fields['friend_user_id']);
                })
                ->delete();

            // notify user that their friend request was accepted
            $recipient = User::find($fields['friend_user_id'], ['id', 'username']);
            $recipient->notify(new FriendAcceptedNotification(auth()->user()));
            // increment their notifications count
            User::where('id', $fields['friend_user_id'])->increment('notifications_count');
            broadcast(new NotificationCountUpdated($recipient->id,true));

            // notification to oneself that you are now friends
            auth()->user()->notify(new FriendAcceptedNotification($recipient));
            // increment out notifications count
            User::where('id', auth()->id())->increment('notifications_count');
            broadcast(new NotificationCountUpdated(auth()->id(), true));

            // broadcast to the shouts and profile pages of both users that the friend request has been accepted
            broadcast(new FriendRequestAccepted(auth()->id(), $recipient->id));
            broadcast(new FriendRequestAccepted($recipient->id, auth()->id()));

        }

        return $friend_created;
    }

    public function unFriend(CheckIfBlockedService $checkIfBlockedService): void
    {

        $fields = request()->validate(['friend_user_id' => ['required', 'integer']]);

        $checkIfBlockedService->isBlocked($fields['friend_user_id']);

        $authId = auth()->id();

        Friend::where(function ($query) use ($fields, $authId)  {
            $query->where('user_id', $authId)->where('friend_user_id', $fields['friend_user_id']);
        })
            ->orWhere(function ($query) use ($fields, $authId) {
                $query->where('user_id', $fields['friend_user_id'])->where('friend_user_id', $authId);
            })
            ->delete();

        // delete any likes of private shouts between the two users
        $query = Save::join('shouts', 'saves.shout_id', '=', 'shouts.id')
            ->where('shouts.private', 1)
            ->where(function ($query) use ($authId, $fields) {
                $query->where(function ($query) use ($authId, $fields) {
                    $query->where('saves.user_id', $authId)
                        ->where('shouts.user_id', $fields['friend_user_id']);
                })->orWhere(function ($query) use ($authId, $fields) {
                    $query->where('saves.user_id', $fields['friend_user_id'])
                        ->where('shouts.user_id', $authId);
                });
            });

        $deletedShoutIds = (clone $query)
            ->pluck('saves.shout_id')
            ->toArray();

        if (count($deletedShoutIds)) {
            // run the query to delete the saves
            $query->delete();

            // decrement the saves_count of the associated shout rows
            Shout::whereIn('id', $deletedShoutIds)
                ->decrement('saves_count', 1);
        }

        // delete the notifications we and the unfriended user received when becoming friends
        $authId = auth()->id();
        // friend request sent and friend request accepted notifications
        $query = DatabaseNotification::query()
            ->whereIn('notifiable_id', [$authId, $fields['friend_user_id']])
            ->whereIn('type', [
                FriendRequestNotification::class,
                FriendAcceptedNotification::class,
            ]);

        // get counts for each user of the number of unread notifications that will be deleted
        // ***
        // THIS DOESN'T WORK FOR THE NOTIFICATIONS PAGE AND NEEDS TO BE FIXED - good for the notifications widget
        // ***
        $notificationsToDelete = $query
            ->select('id', 'notifiable_id', 'read_at')
            ->get()
            ->toArray();

        foreach ($notificationsToDelete as $notificationToDelete) {

            if (! $notificationToDelete['read_at']) {
                broadcast(new NotificationCountUpdated($notificationToDelete['notifiable_id'], false));
            }
            else {
                // broadcast deleted notification id if the deleted notification has been read, so it can be removed from any list
                broadcast(new NotificationDeleted($notificationToDelete['notifiable_id'], $notificationToDelete['id']));
                // we also need to broadcast to the notifications widget to reset the unread count to zero
                broadcast(new NotificationCountReset($notificationToDelete['notifiable_id']));
            }
        }

        /*

        $unreadCounts[$authId] = (clone $query)
            ->whereNull('read_at')
            ->where('notifiable_id', $authId)
            ->count();
        $unreadCounts[$fields['friend_user_id']] = (clone $query)
            ->whereNull('read_at')
            ->where('notifiable_id', $fields['friend_user_id'])
            ->count();

        // for each unread notification to be deleted we
        foreach($unreadCounts as $user_id => $unreadCount) {
            for ($i = 0; $i < $unreadCount; $i++) {
                // broadcast to that user's browser to decrement the unread notification count
                broadcast(new NotificationCountUpdated($user_id, false));
            }
            // then we decrease the notification count stored in the users table for each user by the correct amount
            User::where('id', $user_id)->decrement('notifications_count', $unreadCount);
        }
*/
        $query->delete();

        // broadcast to the shouts and profile pages that they are no longer friends
        broadcast(new Unfriended($fields['friend_user_id'], auth()->id()));
        broadcast(new Unfriended(auth()->id(), $fields['friend_user_id']));
    }

    public function cancelFriendRequest(CheckIfBlockedService $checkIfBlockedService): int | null
    {
        $fields = request()->validate(['friend_user_id' => ['required', 'integer']]);

        $checkIfBlockedService->isBlocked($fields['friend_user_id']);

        // first check if there is a row in friends and whether it is accepted
        $accepted = Friend::where('user_id', auth()->id())
            ->where('friend_user_id', $fields['friend_user_id'])
            ->value('accepted');

        // too late to cancel friend request because friend request already accepted
        if ($accepted === 1) return -1;

        // friend request already cancelled
        if ($accepted === null) return null;

        Friend::where('user_id', auth()->id())
            ->where('friend_user_id', $fields['friend_user_id'])
            ->where('accepted', 0)
            ->delete();

        // delete the notification that was sent to the user whose friend request has been cancelled
        // delete notification to the user being unfollowed
        $recipient = new User();
        $recipient->setAttribute('id', $fields['friend_user_id']);
        $recipient->exists = true;

        $notification = $recipient->notifications()
            ->where('type', FriendRequestNotification::class)
            ->where('data->sender_id', auth()->id())
            ->first(['id', 'read_at']);

        if ($notification && ! $notification?->read_at) {
            // broadcast this to the person whose friend request was cancelled if the deleted notification was unread
            broadcast(new NotificationCountUpdated($fields['friend_user_id'], false));
            User::where('id', $fields['friend_user_id'])->decrement('notifications_count');
        }
        else if ($notification && $notification['read_at']) {
            // broadcast deleted notification id if the deleted notification has been read, so it can be removed from any list
            broadcast(new NotificationDeleted($fields['friend_user_id'], $notification->id));
            // we also need to broadcast to the notifications widget to reset the unread count to zero
            broadcast(new NotificationCountReset($fields['friend_user_id']));
        }
        $notification?->delete();

        // broadcast to the shouts and profile pages that the friend request has been cancelled
        broadcast(new FriendRequestCancelled($recipient->id, auth()->id()));

        return null;
    }

}
