<?php

namespace App\Http\Controllers;

use App\Models\Shout;
use App\Models\User;
use App\Notifications\FriendAcceptedNotification;
use App\Notifications\FriendRequestNotification;
use Illuminate\Database\QueryException;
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

            // delete any 'follows' row
            Follow::where(function ($query) use ($fields)  {
                $query->where('user_id', $fields['friend_user_id'])->where('following_user_id', auth()->id());
            })
                ->orWhere(function ($query) use ($fields) {
                    $query->where('user_id', auth()->id())->where('following_user_id', $fields['friend_user_id']);
                })
                ->delete();

            // notify user that their friend request was accepted
            $recipient = User::find($fields['friend_user_id'], ['id', 'username']);
            $recipient->notify(new FriendAcceptedNotification(auth()->user()));
            User::where('id', $fields['friend_user_id'])->increment('notifications_count');

            // notification to oneself that you are now friends
            auth()->user()->notify(new FriendAcceptedNotification($recipient));
            User::where('id', auth()->id())->increment('notifications_count');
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

        // get an array of shout ids where the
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

        return null;
    }

}
