<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use App\Models\Friend;
use App\Models\Follow;
use App\Models\Block;

class BlockController extends Controller
{

    public function create(): void
    {
        $fields = request()->validate(['blocked_user_id' => ['required', 'integer']]);

        // check that they are not trying to block themselves
        if ($fields['blocked_user_id'] === auth()->id()) abort(403);

        // try to block them
        try {
            Block::create([
                'user_id' => auth()->id(),
                'blocked_user_id' => $fields['blocked_user_id']
            ]);

            // then delete any 'friends' row
            Friend::where(function ($query) use ($fields)  {
                $query->where('user_id', auth()->id())->where('friend_user_id', $fields['blocked_user_id']);
            })
                ->orWhere(function ($query) use ($fields) {
                    $query->where('user_id', $fields['blocked_user_id'])->where('friend_user_id', auth()->id());
                })
                ->delete();

            // then delete any 'follows' rows
            Follow::where(function ($query) use ($fields)  {
                $query->where('user_id', auth()->id())->where('following_user_id', $fields['blocked_user_id']);
            })
                ->orWhere(function ($query) use ($fields) {
                    $query->where('user_id', $fields['blocked_user_id'])->where('following_user_id', auth()->id());
                })
                ->delete();

        }
        catch (QueryException $e) {
            // if it fails for reason other than they are already blocked, get the error
            if ($e->getCode() != 23000) throw $e;
            else abort(403);
        }
    }

    public function destroy(): bool
    {
        $fields = request()->validate(['blocked_user_id' => ['required', 'integer']]);

        return Block::where('user_id', auth()->id())
            ->where('blocked_user_id', $fields['blocked_user_id'])
            ->delete();
    }



}
