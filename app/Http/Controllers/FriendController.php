<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use App\Models\Friend;
use App\Models\Follow;
use App\Models\Block;

class FriendController extends Controller
{

    public function sendFriendRequest(): bool
    {

        $fields = request()->validate(['friend_user_id' => ['required', 'integer']]);

        if ($fields['friend_user_id'] === auth()->id()) return false;

        // check that they are not blocked
        if ($this->isBlocked($fields['friend_user_id'])) return false;

        // try to make a friend request
        try {
            Friend::create([
                'user_id' => auth()->id(),
                'friend_user_id' => $fields['friend_user_id'],
                'accepted' => false
            ]);

            return true;
        }
        catch (QueryException $e) {
            // friends row already exists (db constraint violation), so we return failed
            if ($e->getCode() == 23000) return false;
            else throw $e; // Re-throw other database errors
        }



    }

    public function unFriend(): bool
    {

        $fields = request()->validate(['friend_user_id' => ['required', 'integer']]);

        return Friend::where(function ($query) use ($fields)  {
            $query->where('user_id', auth()->id())->where('friend_user_id', $fields['friend_user_id']);
        })
            ->orWhere(function ($query) use ($fields) {
                $query->where('user_id', $fields['friend_user_id'])->where('friend_user_id', auth()->id());
            })
            ->delete();
    }


    public function approveFriendRequest(): bool
    {

        $fields = request()->validate(['friend_user_id' => ['required', 'integer']]);

        // check that they are not blocked
        // if ($this->isBlocked($fields['friend_user_id'])) return false;

        $friend_result =  Friend::where('user_id', $fields['friend_user_id'])
            ->where('friend_user_id', auth()->id())
            ->where('accepted', false)
            ->update(['accepted' => true]);

        // delete any 'follows' row
        Follow::where(function ($query) use ($fields)  {
            $query->where('user_id', $fields['friend_user_id'])->where('following_user_id', auth()->id());
        })
            ->orWhere(function ($query) use ($fields) {
                $query->where('user_id', $fields['friend_user_id'])->where('following_user_id', auth()->id());
            })
            ->delete();

        return $friend_result;

    }


    public function cancelFriendRequest(): bool
    {

        $fields = request()->validate(['friend_user_id' => ['required', 'integer']]);

        return Friend::where('user_id', auth()->id())
            ->where('friend_user_id', $fields['friend_user_id'])
            ->delete();
    }



    private function isBlocked($friend_user_id): bool
    {
        // check that there are no block rows
        return (bool)Block::where(function ($query) use ($friend_user_id)  {
            $query->where('user_id', auth()->id())->where('blocked_user_id', $friend_user_id);
        })
            ->orWhere(function ($query) use ($friend_user_id) {
                $query->where('user_id', $friend_user_id)->where('blocked_user_id', auth()->id());
            })
            ->value('id');
    }





}
