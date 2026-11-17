<?php

namespace App\Http\Controllers;

use App\Events\NotificationCountReset;
use App\Events\NotificationCountUpdated;
use App\Events\NotificationDeleted;
use App\Models\Friend;
use App\Models\User;
use App\Notifications\ShoutSavedNotification;
use App\Services\CheckIfBlockedService;
use App\Models\Save;
use App\Models\Shout;
use Illuminate\Support\Facades\DB;

class SaveController extends Controller
{

    public function store(): void
    {
        $field = request()->validate(['shout_id' => ['required', 'integer']]);

        $authId = auth()->id();

        $shout = Shout::query()
            ->where('shouts.id', $field['shout_id'])
            // Do not allow users to save their own shouts
            ->where('shouts.user_id', '!=', $authId)
            // Apply visibility rules
            ->where(function ($query) use ($authId) {
                // 1. Public shouts
                $query->where('shouts.private', 0)
                    // 2. Private shouts not belonging to a group:
                    //    the author must be an accepted friend
                    ->orWhere(function ($query) use ($authId) {
                        $query->where('shouts.private', 1)
                            ->whereNull('shouts.group_id')
                            ->whereExists(function ($friendQuery) use ($authId) {
                                $friendQuery->selectRaw('1')
                                    ->from('friends')
                                    ->where('friends.accepted', 1)
                                    ->where(function ($q) use ($authId) {
                                        $q->where(function ($q2) use ($authId) {
                                            $q2->whereColumn(
                                                'friends.user_id',
                                                'shouts.user_id'
                                            )->where(
                                                'friends.friend_user_id',
                                                $authId
                                            );
                                        })->orWhere(function ($q2) use ($authId) {
                                            $q2->whereColumn(
                                                'friends.friend_user_id',
                                                'shouts.user_id'
                                            )->where(
                                                'friends.user_id',
                                                $authId
                                            );
                                        });
                                    });
                            });
                    })
                    // 3. Private shouts in a group:
                    //    the user must have access to the group,
                    //    regardless of whether they are friends with the author
                    ->orWhere(function ($query) use ($authId) {
                        $query->where('shouts.private', 1)
                            ->whereNotNull('shouts.group_id')
                            ->where(function ($groupQuery) use ($authId) {
                                // Group owner
                                $groupQuery->whereExists(function ($sub) use ($authId) {
                                    $sub->selectRaw('1')
                                        ->from('groups')
                                        ->whereColumn(
                                            'groups.id',
                                            'shouts.group_id'
                                        )
                                        ->where('groups.owner_id', $authId);
                                })
                                    // Group admin
                                    ->orWhereExists(function ($sub) use ($authId) {
                                        $sub->selectRaw('1')
                                            ->from('group_admins')
                                            ->whereColumn(
                                                'group_admins.group_id',
                                                'shouts.group_id'
                                            )
                                            ->where('group_admins.user_id', $authId);
                                    })
                                    // Group subscriber
                                    ->orWhereExists(function ($sub) use ($authId) {
                                        $sub->selectRaw('1')
                                            ->from('group_users')
                                            ->whereColumn(
                                                'group_users.group_id',
                                                'shouts.group_id'
                                            )
                                            ->where('group_users.user_id', $authId);
                                    });
                            });
                    });
            })
            // Never allow saving shouts if either user has blocked the other
            ->whereNotExists(function ($blockQuery) use ($authId) {
                $blockQuery->selectRaw('1')
                    ->from('blocks')
                    ->where(function ($query) use ($authId) {
                        // The author blocked the logged-in user
                        $query->where(function ($q) use ($authId) {
                            $q->whereColumn(
                                'blocks.user_id',
                                'shouts.user_id'
                            )->where(
                                'blocks.blocked_user_id',
                                $authId
                            );
                        })
                            // The logged-in user blocked the author
                            ->orWhere(function ($q) use ($authId) {
                                $q->whereColumn(
                                    'blocks.blocked_user_id',
                                    'shouts.user_id'
                                )->where(
                                    'blocks.user_id',
                                    $authId
                                );
                            });
                    });
            })
            ->first(['id', 'user_id']);

        // If the shout does not exist or the user is not allowed to save it
        if (! $shout) abort(403);

        // save the save
        $save = Save::firstOrCreate(['user_id' => $authId, 'shout_id' => $shout->id]);

        // increment the saves_count in the shout
        if ($save->wasRecentlyCreated) {
            // A new save row was created, so increment saves_count
            $shout->increment('saves_count');
        }

        // notify shout owner that their shout was saved
        $recipient = new User();
        $recipient->setAttribute('id', $shout->user_id);
        $recipient->exists = true;
        $recipient->notify(new ShoutSavedNotification(['shout_id' => $shout->id]));
        User::where('id', $shout->user_id)->increment('notifications_count');

        broadcast(new NotificationCountUpdated($recipient->id, true));

    }


    public function destroy(): void
    {
        $field = request()->validate(['shout_id' => ['required', 'integer']]);

        $auth_id = auth()->id();

        $save = Save::where('user_id', $auth_id)
            ->where('shout_id', $field['shout_id'])
            ->delete();

        if ($save === 1) {

            $shout = Shout::where('id', $field['shout_id'])->first(['id', 'user_id']);
            $shout->decrement('saves_count');

            // delete the notification that was sent to the user whose shout was saved
            $recipient = new User();
            $recipient->setAttribute('id', $shout->user_id);
            $recipient->exists = true;

            $notification = $recipient->notifications()
                ->where('type', ShoutSavedNotification::class)
                ->where('data->sender_username', auth()->user()->username)
                ->first(['id', 'read_at']);

            if ($notification && ! $notification['read_at']) {
                // broadcast this to the owner of the saved post if the deleted notification was unread
                broadcast(new NotificationCountUpdated($shout->user_id, false, $notification->id));
            }
            else if ($notification && $notification['read_at']) {
                // broadcast deleted notification id if the deleted notification has been read, so it can be removed from any list
                broadcast(new NotificationDeleted($shout->user_id, $notification->id));
                // we also need to broadcast to the notifications widget to reset the unread count to zero
                broadcast(new NotificationCountReset($shout->user_id)); // is this right?

            }
            $notification?->delete();
        }


    }






}
