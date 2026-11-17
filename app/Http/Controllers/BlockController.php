<?php

namespace App\Http\Controllers;

use App\Events\Blocked;
use App\Events\NotificationCountUpdated;
use App\Models\Comment;
use App\Models\Group;
use App\Models\Shout;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use App\Models\Friend;
use App\Models\Follow;
use App\Models\Block;
use App\Models\Save;
use Illuminate\Support\Facades\DB;

class BlockController extends Controller
{

    public function create(): void
    {
        $field = request()->validate(['blocked_user_id' => ['required', 'integer']]);

        $authId = auth()->id();
        $blockedUserId = $field['blocked_user_id'];

        // check that they are not trying to block themselves
        if ($blockedUserId === $authId) abort(403);

        // try to block them
        try {


            Block::create([
                'user_id' => $authId,
                'blocked_user_id' => $blockedUserId
            ]);

            // then delete any 'friends' row
            Friend::where(function ($query) use ($blockedUserId, $authId)  {
                $query->where('user_id', $authId)->where('friend_user_id', $blockedUserId);
            })
                ->orWhere(function ($query) use ($blockedUserId, $authId) {
                    $query->where('user_id', $blockedUserId)->where('friend_user_id', $authId);
                })
                ->delete();

            // then delete any 'follows' rows
            Follow::where(function ($query) use ($blockedUserId, $authId)  {
                $query->where('user_id', $authId)->where('following_user_id', $blockedUserId);
            })
                ->orWhere(function ($query) use ($blockedUserId, $authId) {
                    $query->where('user_id', $blockedUserId)->where('following_user_id', $authId);
                })
                ->delete();

            // then delete any saved shouts the user has from the blocked user and vice versa
            // make the query first
            $query = Save::join('shouts', 'saves.shout_id', '=', 'shouts.id')
                ->where(function ($query) use ($blockedUserId, $authId) {
                    $query->where('saves.user_id', $authId)
                        ->where('shouts.user_id', $blockedUserId);
                })
                ->orWhere(function ($query) use ($blockedUserId, $authId)  {
                    $query->where('saves.user_id', $blockedUserId)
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

            // delete all the blocked user's notifications that come from the blocker
            $recipient = new User();
            $recipient->setAttribute('id', $blockedUserId);
            $recipient->exists = true;

            $notifications = $recipient->notifications()
                ->where('data->sender_id', $authId)
                ->get(['id', 'read_at']);

            // if any of the notifications that are to be deleted are unread, then broadcast to remove that notification from the blocked user's browser
            foreach ($notifications as $notification) {
                if (! $notification->read_at) {
                    broadcast(
                        new NotificationCountUpdated(
                            $recipient->id,
                            false
                        )
                    );
                }
                $notification->delete();
            }

            // delete the following comments:

            // comments made by the blocked user that are on our shouts (and their replies)
            // comments made by us that are on the blocked user's shouts (and their replies)
            // comments made by us that are replies to the blocked user's comments, on shouts belonging to a third party (and their replies)
            // comments made by the blocked user that are replies to our comments, on shouts belonging to a third party (and their replies)
            // thank you chatGPT
            DB::transaction(function () use ($authId, $blockedUserId) {

                $rootComments = Comment::select([
                    'comments.id',
                    'comments.shout_id',
                ])
                    ->join('shouts', 'shouts.id', '=', 'comments.shout_id')
                    ->where(function ($query) use ($authId, $blockedUserId) {

                        // User 1 commenting on User 2's shout
                        $query->where(function ($query) use ($authId, $blockedUserId) {
                            $query->where('comments.user_id', $authId)
                                ->where('shouts.user_id', $blockedUserId);
                        })

                            // User 2 commenting on User 1's shout
                            ->orWhere(function ($query) use ($authId, $blockedUserId) {
                                $query->where('comments.user_id', $blockedUserId)
                                    ->where('shouts.user_id', $authId);
                            })

                            // Either user replying to the other's comment
                            // on somebody else's shout
                            ->orWhere(function ($query) use ($authId, $blockedUserId) {

                                $query->whereNotIn('shouts.user_id', [
                                    $authId,
                                    $blockedUserId,
                                ])
                                    ->whereExists(function ($query) use (
                                        $authId,
                                        $blockedUserId
                                    ) {
                                        $query->selectRaw('1')
                                            ->from('comments as parent')
                                            ->whereColumn(
                                                'parent.id',
                                                'comments.comment_id'
                                            )
                                            ->where(function ($query) use (
                                                $authId,
                                                $blockedUserId
                                            ) {

                                                // User 1 replied to User 2
                                                $query->where(function ($query) use (
                                                    $authId,
                                                    $blockedUserId
                                                ) {
                                                    $query->where(
                                                        'comments.user_id',
                                                        $authId
                                                    )
                                                        ->where(
                                                            'parent.user_id',
                                                            $blockedUserId
                                                        );
                                                })

                                                    // User 2 replied to User 1
                                                    ->orWhere(function ($query) use (
                                                        $authId,
                                                        $blockedUserId
                                                    ) {
                                                        $query->where(
                                                            'comments.user_id',
                                                            $blockedUserId
                                                        )
                                                            ->where(
                                                                'parent.user_id',
                                                                $authId
                                                            );
                                                    });
                                            });
                                    });
                            });
                    })->get();

                // Nothing to delete.
                if ($rootComments->isEmpty()) return;

                // Find every comment that will actually disappear,
                // including descendants that will be cascade deleted.
                $rootIds = $rootComments->pluck('id')->implode(',');

                $commentsToDelete = DB::select("
                    WITH RECURSIVE comment_tree AS (
                        SELECT id, shout_id FROM comments
                        WHERE id IN ($rootIds)
                        UNION
                        SELECT c.id, c.shout_id FROM comments c
                        INNER JOIN comment_tree ct ON c.comment_id = ct.id
                    )
                    SELECT shout_id, COUNT(DISTINCT id) AS deleted_count
                    FROM comment_tree GROUP BY shout_id
                ");

                // Update comments_count before deleting the comments.
                foreach ($commentsToDelete as $row) {
                    Shout::where('id', $row->shout_id)
                        ->decrement(
                            'comments_count',
                            $row->deleted_count
                        );
                }
                // Delete the root comments.
                // The database's ON DELETE CASCADE will delete all
                // replies underneath them.
                Comment::whereIn('id', $rootComments->pluck('id'))->delete();
            });

            // broadcast to the blocked user that they are blocked
            broadcast(new Blocked(auth()->id(), $recipient->id));
        }
        catch (QueryException $e) {
            // if it fails for reason other than they are already blocked, get the error
            if ($e->getCode() != 23000) throw $e;
            else abort(403);
        }

        // groups: we need to get an array for each blocked user of all private groups that they own
        $blocking_user_group_ids = Group::where('owner_id', $authId)
            ->pluck('id')
            ->toArray();

        $blocked_user_group_ids = Group::where('owner_id', $blockedUserId)
            ->pluck('id')
            ->toArray();

        // remove all the shouts by each blocked user from any groups that the other is an owner of
        Shout::where(function ($query) use ($authId, $blocked_user_group_ids) {
            $query->where('user_id', $authId)
                ->whereIn('group_id', $blocked_user_group_ids);
        })
            ->orWhere(function ($query) use ($blockedUserId, $blocking_user_group_ids) {
                $query->where('user_id', $blockedUserId)
                    ->whereIn('group_id', $blocking_user_group_ids);
            })
            ->delete();

        // remove the blocked user from any groups that the blocking user is an owner of, and vice versa
        foreach (['group_users', 'group_admins'] as $table) {
            DB::table($table)
                ->where(function ($query) use ($blockedUserId, $blocking_user_group_ids) {
                    $query->where('user_id', $blockedUserId)
                        ->whereIn('group_id', $blocking_user_group_ids);
                })
                ->orWhere(function ($query) use ($authId, $blocked_user_group_ids) {
                    $query->where('user_id', $authId)
                        ->whereIn('group_id', $blocked_user_group_ids);
                })
                ->delete();
        }

        // remove all invites by each blocked user to the other
        DB::table('group_invites')
            ->where(function ($query) use ($authId, $blockedUserId) {
                $query->where('user_id', $authId)
                    ->where('invited_user_id', $blockedUserId);
            })
            ->orWhere(function ($query) use ($authId, $blockedUserId) {
                $query->where('user_id', $blockedUserId)
                    ->where('invited_user_id', $authId);
            })
            ->delete();

    }

    public function destroy(): bool
    {
        $fields = request()->validate(['blocked_user_id' => ['required', 'integer']]);

        return Block::where('user_id', auth()->id())
            ->where('blocked_user_id', $fields['blocked_user_id'])
            ->delete();
    }



}
