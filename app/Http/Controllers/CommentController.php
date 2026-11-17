<?php

namespace App\Http\Controllers;

use App\Events\CommentAdded;
use App\Events\CommentDeleted;
use App\Events\NotificationCountReset;
use App\Events\NotificationCountUpdated;
use App\Events\NotificationDeleted;
use App\Models\Comment;
use App\Models\Shout;
use App\Models\User;
use App\Notifications\NewCommentNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommentController extends Controller
{


    public function getComments(int $shout_id) {

        $field = request()->validate([
            'own_shout' => ['required', 'boolean']
        ]);

        // we don't need to filter out comments by blocked users if we are looking at our own post because any comments would be deleted when that user was blocked
        if ($field['own_shout']) {
            return Comment::where('shout_id', $shout_id)
                ->join('users', 'comments.user_id', '=', 'users.id')
                ->orderBy('comment_id')
                ->orderBy('comments.id')
                ->get([
                    'comments.id',
                    'comments.comment_id',
                    'comments.text',
                    'users.username',
                ]);
        }

        // otherwise we need to filter out blocked comments
        $authId = auth()->id();

        return Comment::where('shout_id', $shout_id)
            ->join('users', 'comments.user_id', '=', 'users.id')
            ->whereNotExists(function ($query) use ($authId) {
                $query->selectRaw('1')
                    ->from('blocks')
                    ->where(function ($query) use ($authId) {
                        $query->whereColumn('blocks.blocked_user_id', 'comments.user_id')
                            ->where('blocks.user_id', $authId);
                    })
                    ->orWhere(function ($query) use ($authId) {
                        $query->whereColumn('blocks.user_id', 'comments.user_id')
                            ->where('blocks.blocked_user_id', $authId);
                    });
            })
            ->orderBy('comment_id')
            ->orderBy('comments.id')
            ->get([
                'comments.id',
                'comments.comment_id',
                'comments.text',
                'users.username',
            ]);

    }



    public function create(int $shout_id): void
    {

        $fields = request()->validate([
            'comment_id' => ['nullable', 'integer'],
            'text' => ['required', 'string', 'min:1', 'max:900'],
        ]);

        $shout = Shout::find($shout_id, ['id', 'user_id']);

        if (! $shout) abort(404);


        $new_comment_id = Comment::create([
            'user_id' => auth()->id(),
            'shout_id' => $shout_id,
            'comment_id' => $fields['comment_id'],
            'text' => $fields['text'],
        ])->id;

        $shout->increment('comments_count');

        // if the user commented on someone else's shout then notify them that the comment was made
        if ($shout->user_id !== auth()->id()) {

            $recipient = new User();
            $recipient->setAttribute('id', $shout->user_id);
            $recipient->exists = true;
            // create the notification
            $recipient->notify(new NewCommentNotification(['shout_id' => $shout_id, 'comment_id' => $new_comment_id, 'comment_text' => substr($fields['text'], 0, 50) . '...']));
            // increment the shout's owner's notification count
            User::where('id', $shout->user_id)->increment('notifications_count');
            // broadcast this to the shout's owner
            broadcast(new NotificationCountUpdated($recipient->id, true));
        }

        // broadcast the new comment to whoever has the comments open
        broadcast(
            new CommentAdded(
                $shout_id,
                $new_comment_id,
                $fields['comment_id'],
                auth()->user()->username,
                $fields['text']
            )
        );

    }


    public function destroy(Int $comment_id): void
    {

        $fields = request()->validate([
            'shout_id' => ['required', 'integer'],
            'shout_user_id' => ['required', 'integer'],
        ]);

        // work out the number of replies to the comment to be deleted, to update the shout comments_count
        $comments = DB::select('
            WITH RECURSIVE comment_tree AS (SELECT id FROM comments WHERE id = ?
                UNION ALL
                SELECT c.id FROM comments c
                INNER JOIN comment_tree ct ON c.comment_id = ct.id
            )
            SELECT id
            FROM comment_tree
        ', [$comment_id]);

        $comment_ids = array_column($comments, 'id');
        $comments_deleted = count($comment_ids);

        Comment::where('id', $comment_id)
            ->where('user_id', auth()->id())
            ->delete();

        Shout::where('id', $fields['shout_id'])
            ->decrement('comments_count', $comments_deleted);


        // if the user is deleting a comment made on someone else's shout then we need to delete the notification that was sent to the shout's owner
        if ($fields['shout_user_id'] !== auth()->id()) {

            $recipient = new User();
            $recipient->setAttribute('id', $fields['shout_user_id']);
            $recipient->exists = true;

            $unread_notifications_to_delete = 0;

            // loop through all the comments that are going to be deleted
            foreach ($comment_ids as $comment_id) {
                $notification = $recipient->notifications()
                    ->where('type', NewCommentNotification::class)
                    ->where('data->comment_id', $comment_id)
                    ->first(['id', 'read_at']);

                // delete the notification that was sent
                if ($notification && ! $notification['read_at']) {
                    // broadcast this to the owner of the shout if the deleted notification was unread
                    broadcast(new NotificationCountUpdated($fields['shout_user_id'], false, $notification->id));
                    // increment the amount we will need to decrement the unread notifications count
                    $unread_notifications_to_delete++;
                }
                else if ($notification && $notification['read_at']) {
                    // broadcast deleted notification id if the deleted notification has been read, so it can be removed from any list
                    broadcast(new NotificationDeleted($fields['shout_user_id'], $notification->id));
                }
                $notification?->delete();
            }

            // decrement the user's unread notification count
            User::where('id', $fields['shout_user_id'])
                ->decrement('notifications_count', $unread_notifications_to_delete);
        }

        // broadcast to whoever has the comments open that the comment(s) are deleted
        broadcast(new CommentDeleted($fields['shout_id'], $comment_id, $comments_deleted));

    }

}
