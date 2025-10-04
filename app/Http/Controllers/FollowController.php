<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use App\Models\Friend;
use App\Models\Follow;
use App\Models\Block;

class FollowController extends Controller
{

    public function create(): bool
    {
        $fields = request()->validate(['following_user_id' => ['required', 'integer']]);

        if ($fields['following_user_id'] === auth()->id()) return false;

        // check that they are not blocked
        $blocked = Block::where(function ($query) use ($fields)  {
            $query->where('user_id', auth()->id())->where('blocked_user_id', $fields['following_user_id']);
        })
            ->orWhere(function ($query) use ($fields) {
                $query->where('user_id', $fields['following_user_id'])
                    ->where('blocked_user_id', auth()->id());
            })
            ->value('id');

        if ($blocked) return false;

        // try to follow them
        try {
            Follow::create([
                'user_id' => auth()->id(),
                'following_user_id' => $fields['following_user_id']
            ]);

            // then delete any 'friends' row
            Friend::where(function ($query) use ($fields)  {
                $query->where('user_id', auth()->id())->where('friend_user_id', $fields['following_user_id']);
            })
                ->orWhere(function ($query) use ($fields) {
                    $query->where('user_id', $fields['following_user_id'])->where('friend_user_id', auth()->id());
                })
                ->delete();

            return true;
        }
        catch (QueryException $e) {
            // follows row already exists (db constraint violation), so we return failed
            if ($e->getCode() == 23000) return false;
            else throw $e; // Re-throw other database errors
        }
    }

    public function destroy(): bool
    {

        $fields = request()->validate(['following_user_id' => ['required', 'integer']]);

        return Follow::where('user_id', auth()->id())
            ->where('following_user_id', $fields['following_user_id'])
            ->delete();
    }


}
