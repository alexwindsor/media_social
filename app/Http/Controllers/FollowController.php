<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use App\Services\CheckIfBlockedService;
use App\Models\User;
use App\Models\Friend;
use App\Models\Follow;
use App\Notifications\FollowNotification;
use App\Events\NotificationCountUpdated;
use App\Events\Followed;
use App\Events\Unfollowed;

class FollowController extends Controller
{

    public function create(CheckIfBlockedService $checkIfBlockedService): ?string
    {
        $fields = request()->validate(['following_user_id' => ['required', 'integer']]);

        // check that they are not trying to follow themselves
        if ($fields['following_user_id'] === auth()->id()) return null;

        // check that they are not blocked
        $checkIfBlockedService->isBlocked($fields['following_user_id']);

        // check that they are not already friends
        if (Friend::isFriendsWith($fields['following_user_id'])) {
            return 'You cannot follow a friend';
        }


        // try to follow them
        try {
            Follow::create([
                'user_id' => auth()->id(),
                'following_user_id' => $fields['following_user_id']
            ]);

            // then delete any 'friends' row
            // Friend::where(function ($query) use ($fields) {
            //     $query->where(function ($q) use ($fields) {
            //         $q->where('user_id', auth()->id())
            //             ->where('friend_user_id', $fields['following_user_id']);
            //     })
            //         ->orWhere(function ($q) use ($fields) {
            //             $q->where('user_id', $fields['following_user_id'])
            //                 ->where('friend_user_id', auth()->id());
            //         });
            // })
            //     ->where('accepted', 1)
            //     ->delete();


            // broadcast to both users' browsers that we're following them
            broadcast(new Followed(auth()->id(), $fields['following_user_id']));
        }
        catch (QueryException $e) {
            // if it fails for any reason other than they are already following the user, then get the error
            if ($e->getCode() != 23000) throw $e;
        }

        return null;
    }


    public function destroy(CheckIfBlockedService $checkIfBlockedService): void
    {

        $fields = request()->validate(['following_user_id' => ['required', 'integer']]);

        // check that they are not blocked
        $checkIfBlockedService->isBlocked($fields['following_user_id']);

        Follow::where('user_id', auth()->id())
            ->where('following_user_id', $fields['following_user_id'])
            ->delete();

        // broadcast to oneself and the unfollowed user that we're not following them anymore
        broadcast(new Unfollowed(auth()->id(), $fields['following_user_id']));

    }

    // if a user is followed by or receives a friend request from someone when they are on their own profile page,
    // we need to retrieve the username and relationship data so that user can be added to the list
    /*public function getUsernameAndRelationships() : array
    {

        $fields = request()->validate(
            [
                'user_id' => ['required', 'integer'],
                'data' => ['required', 'string']
            ]);

        $follower_id = $fields['user_id'];
        $auth_id = auth()->id();

        return User::query()
            ->select(
                'users.username',
                'friends.user_id',
                'friends.friend_user_id'
            )
            ->leftJoin('friends', function ($join) use ($follower_id, $auth_id) {
                $join->where(function ($query) use ($follower_id, $auth_id) {
                    $query->where('friends.user_id', $auth_id)
                        ->where('friends.friend_user_id', $follower_id);
                })->orWhere(function ($query) use ($follower_id, $auth_id) {
                    $query->where('friends.friend_user_id', $auth_id)
                        ->where('friends.user_id', $follower_id);
                });
            })
            ->where('users.id', $follower_id)
            ->first()
            ?->toArray();

    }*/


}
