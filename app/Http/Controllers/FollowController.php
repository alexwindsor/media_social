<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\FollowNotification;
use Illuminate\Database\QueryException;
use App\Services\CheckIfBlockedService;
use App\Models\Friend;
use App\Models\Follow;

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

            // notify user that someone followed them
            $recipient = new User();
            $recipient->setAttribute('id', $fields['following_user_id']);
            $recipient->exists = true;

            $recipient->notify(new FollowNotification());
            User::where('id', $fields['following_user_id'])->increment('notifications_count');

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
    }

}
