<?php

namespace App\Http\Controllers;

use App\Models\Shout;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use App\Models\Friend;
use App\Models\Follow;
use App\Models\Block;
use App\Models\Save;

class BlockController extends Controller
{

    public function create(): void
    {
        $fields = request()->validate(['blocked_user_id' => ['required', 'integer']]);

        $authId = auth()->id();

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

            // then delete any saved shouts the user has from the blocked user and vice versa
            // make the query first
            $query = Save::join('shouts', 'saves.shout_id', '=', 'shouts.id')
                ->where(function ($query) use ($fields, $authId) {
                    $query->where('saves.user_id', $authId)
                        ->where('shouts.user_id', $fields['blocked_user_id']);
                })
                ->orWhere(function ($query) use ($fields, $authId)  {
                    $query->where('saves.user_id', $fields['blocked_user_id'])
                        ->where('shouts.user_id', $authId);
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
