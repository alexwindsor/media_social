<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Shout extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }




    // returns shouts for the front page - all public shouts and all private shouts from friends and  (if logged in)
    public function scopeGetShouts($query)
    {
        $query->select(
            'shouts.id',
            'shouts.user_id',
            'shouts.text',
            'shouts.private',
            'shouts.saves_count',
            'shouts.created_at'
        );

        if (!auth()->check()) {
            return $query
                ->where('shouts.private', 0)
                ->orderByDesc('shouts.created_at');
        }

        $auth_id = auth()->id();

        // Add boolean column for if the user has saved this shout
        $query->selectSub(function ($q) use ($auth_id) {
            $q->selectRaw('EXISTS(
            SELECT 1 FROM saves
            WHERE saves.shout_id = shouts.id
            AND saves.user_id = ?
        )', [$auth_id]);
        }, 'saved');

        $query->where(function ($q) use ($auth_id) {

            // public shouts
            $q->where('shouts.private', 0)

                // own private shouts
                ->orWhere(function ($own) use ($auth_id) {
                    $own->where('shouts.private', 1)
                        ->where('shouts.user_id', $auth_id);
                })

                // friends' private shouts
                ->orWhereExists(function ($f) use ($auth_id) {
                    $f->selectRaw(1)
                        ->from('friends')
                        ->where('friends.accepted', 1)
                        ->where(function ($w) use ($auth_id) {
                            $w->whereColumn('friends.user_id', 'shouts.user_id')
                                ->where('friends.friend_user_id', $auth_id)
                                ->orWhere(function ($w2) use ($auth_id) {
                                    $w2->whereColumn('friends.friend_user_id', 'shouts.user_id')
                                        ->where('friends.user_id', $auth_id);
                                });
                        });
                });
        });

        // blocks (they blocked you)
        $query->whereNotExists(function ($q) use ($auth_id) {
            $q->selectRaw(1)
                ->from('blocks')
                ->whereColumn('blocks.user_id', 'shouts.user_id')
                ->where('blocks.blocked_user_id', $auth_id);
        });

        // blocks (you blocked them)
        $query->whereNotExists(function ($q) use ($auth_id) {
            $q->selectRaw(1)
                ->from('blocks')
                ->whereColumn('blocks.blocked_user_id', 'shouts.user_id')
                ->where('blocks.user_id', $auth_id);
        });

        return $query->orderByDesc('shouts.created_at');
    }


    // return shouts for a user's feed - ie. public shouts from users they are following and public/private shouts from friends
    public function scopeGetShoutsFeed($query)
    {
        $authId = auth()->id();

        return $query
            ->select(
                'shouts.id',
                'shouts.user_id',
                'shouts.text',
                'shouts.private',
                'shouts.saves_count',
                'shouts.created_at'
            )

            // 🔥 Add saved boolean column
            ->selectSub(function ($q) use ($authId) {
                $q->selectRaw('EXISTS(
                SELECT 1 FROM saves
                WHERE saves.shout_id = shouts.id
                AND saves.user_id = ?
            )', [$authId]);
            }, 'saved')

            ->where(function ($q) use ($authId) {

                // 1. Own shouts (public + private)
                $q->where('shouts.user_id', $authId)

                    // 2. Public shouts from followed users or friends
                    ->orWhere(function ($q) use ($authId) {
                        $q->where('shouts.private', 0)
                            ->where(function ($q) use ($authId) {

                                // Following
                                $q->whereExists(function ($sub) use ($authId) {
                                    $sub->selectRaw(1)
                                        ->from('follows')
                                        ->where('follows.user_id', $authId)
                                        ->whereColumn(
                                            'follows.following_user_id',
                                            'shouts.user_id'
                                        );
                                })

                                    // Or friends
                                    ->orWhereExists(function ($sub) use ($authId) {
                                        $sub->selectRaw(1)
                                            ->from('friends')
                                            ->where('friends.accepted', 1)
                                            ->where(function ($q) use ($authId) {
                                                $q->where(function ($q) use ($authId) {
                                                    $q->where('friends.user_id', $authId)
                                                        ->whereColumn(
                                                            'friends.friend_user_id',
                                                            'shouts.user_id'
                                                        );
                                                })
                                                    ->orWhere(function ($q) use ($authId) {
                                                        $q->where('friends.friend_user_id', $authId)
                                                            ->whereColumn(
                                                                'friends.user_id',
                                                                'shouts.user_id'
                                                            );
                                                    });
                                            });
                                    });
                            });
                    })

                    // 3. Private shouts from friends only
                    ->orWhere(function ($q) use ($authId) {
                        $q->where('shouts.private', 1)
                            ->whereExists(function ($sub) use ($authId) {
                                $sub->selectRaw(1)
                                    ->from('friends')
                                    ->where('friends.accepted', 1)
                                    ->where(function ($q) use ($authId) {
                                        $q->where(function ($q) use ($authId) {
                                            $q->where('friends.user_id', $authId)
                                                ->whereColumn(
                                                    'friends.friend_user_id',
                                                    'shouts.user_id'
                                                );
                                        })
                                            ->orWhere(function ($q) use ($authId) {
                                                $q->where('friends.friend_user_id', $authId)
                                                    ->whereColumn(
                                                        'friends.user_id',
                                                        'shouts.user_id'
                                                    );
                                            });
                                    });
                            });
                    });
            })
            ->orderByDesc('shouts.created_at');
    }

    // return shouts by a particular user
    public function scopeGetShoutsByUser($query, $user, $auth_id = null, $private = 0)
    {
        $query->select([
            'shouts.id',
            \DB::raw($user->id . ' as user_id'),
            \DB::raw('"' . $user->username . '" as username'),
            'shouts.text',
            'shouts.private',
            'shouts.saves_count',
            'shouts.created_at',
        ])
            ->where('shouts.user_id', $user->id)
            ->where('shouts.private', '<=', $private);

        if (! $auth_id || $auth_id === $user->id) {
            // if the user is looking at their own shouts page then we can hard code the saved column as 0 as you cannot save your own posts
            $query->selectRaw('0 as saved');
        } else {
            $query->selectSub(function ($q) use ($auth_id) {
                $q->selectRaw('EXISTS(
                SELECT 1 FROM saves
                WHERE saves.shout_id = shouts.id
                AND saves.user_id = ?
            )', [$auth_id]);
            }, 'saved');
        }

        return $query;
    }





    public function scopeGetSavedShouts($query, $profileUser, $authId = null) {

        $authId = auth()->id();

        $query->select([
            'shouts.id',
            'shouts.user_id',
            'shouts.id',
            \DB::raw($profileUser->id . ' as user_id'),
            \DB::raw('"' . $profileUser->username . '" as username'),
            'shouts.text',
            'shouts.private',
            'shouts.saves_count',
            'shouts.created_at',
        ]);

        return $query;
    }



}
