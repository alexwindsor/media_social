<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shout extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }



    // returns shouts for the home page
    // all public shouts and
    // if logged in :
    // all private shouts from friends unless the shout is in a private group that the user is not a member of
    // all private shouts from groups that the user is a member, admin or owner of
    public function scopeGetShouts($query, $auth_id = null)
    {

        // $auth_id is passed in here from the database seeder

        $query->select(
            'shouts.id',
            'shouts.user_id',
            'groups.name as group_name',
            'shouts.text',
            'shouts.private',
            'shouts.saves_count',
            'shouts.comments_count',
            'shouts.created_at'
        );

        $query->leftJoin('groups', 'groups.id', '=', 'shouts.group_id');

        // if not logged in
        if (!auth()->check() && ! $auth_id) {
            return $query
                ->where('shouts.private', 0)
                ->orderByDesc('shouts.created_at');
        }

        if (! $auth_id) $auth_id = auth()->id();

        // Add boolean column for if the user has saved this shout
        $query->selectSub(function ($q) use ($auth_id) {
            $q->selectRaw('EXISTS(
            SELECT 1 FROM saves
            WHERE saves.shout_id = shouts.id
            AND saves.user_id = ?
        )', [$auth_id]);
        }, 'saved');

        $query->where(function ($q) use ($auth_id) {

            // Public shouts
            $q->where('shouts.private', 0)

                // Own private shouts
                ->orWhere(function ($own) use ($auth_id) {
                    $own->where('shouts.private', 1)
                        ->where('shouts.user_id', $auth_id);
                })

                // Private shouts that are NOT in a group,
                // where the author is a friend
                ->orWhere(function ($friend) use ($auth_id) {

                    $friend->where('shouts.private', 1)
                        ->whereNull('shouts.group_id')
                        ->whereExists(function ($f) use ($auth_id) {
                            $f->selectRaw(1)
                                ->from('friends')
                                ->where('friends.accepted', 1)
                                ->where(function ($w) use ($auth_id) {

                                    $w->whereColumn(
                                        'friends.user_id',
                                        'shouts.user_id'
                                    )
                                        ->where(
                                            'friends.friend_user_id',
                                            $auth_id
                                        )

                                        ->orWhere(function ($w2) use ($auth_id) {
                                            $w2->whereColumn(
                                                'friends.friend_user_id',
                                                'shouts.user_id'
                                            )
                                                ->where(
                                                    'friends.user_id',
                                                    $auth_id
                                                );
                                        });
                                });
                        });
                })

                // Private shouts belonging to a group that the user
                // owns, administers, or subscribes to
                ->orWhere(function ($group) use ($auth_id) {

                    $group->where('shouts.private', 1)
                        ->whereNotNull('shouts.group_id')

                        ->where(function ($membership) use ($auth_id) {

                            // User is the group owner
                            $membership->whereExists(function ($owner) use ($auth_id) {
                                $owner->selectRaw(1)
                                    ->from('groups')
                                    ->whereColumn(
                                        'groups.id',
                                        'shouts.group_id'
                                    )
                                    ->where(
                                        'groups.owner_id',
                                        $auth_id
                                    );
                            })

                                // User is a group admin
                                ->orWhereExists(function ($admin) use ($auth_id) {
                                    $admin->selectRaw(1)
                                        ->from('group_admins')
                                        ->whereColumn(
                                            'group_admins.group_id',
                                            'shouts.group_id'
                                        )
                                        ->where(
                                            'group_admins.user_id',
                                            $auth_id
                                        );
                                })

                                // User is a group subscriber
                                ->orWhereExists(function ($subscriber) use ($auth_id) {
                                    $subscriber->selectRaw(1)
                                        ->from('group_users')
                                        ->whereColumn(
                                            'group_users.group_id',
                                            'shouts.group_id'
                                        )
                                        ->where(
                                            'group_users.user_id',
                                            $auth_id
                                        );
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


    // return shouts for a user's feed, /shouts
    // not available if not logged in
    // all of user's own shouts
    // public shouts from users they are following
    // public shouts from friends
    // private shouts from friends, unless they are in groups that the user is not linked to
    // public and private shouts from all groups that the user is linked to (including private posts that the user is not friends with)
    public function scopeGetShoutsFeed($query)
    {
        $authId = auth()->id();

        return $query
            ->select(
                'shouts.id',
                'shouts.user_id',
                'shouts.text',
                'groups.name as group_name',
                'shouts.private',
                'shouts.saves_count',
                'shouts.comments_count',
                'shouts.created_at'
            )
            ->leftJoin('groups', 'groups.id', '=', 'shouts.group_id')

            ->selectSub(function ($q) use ($authId) {
                $q->selectRaw('EXISTS(
            SELECT 1 FROM saves
            WHERE saves.shout_id = shouts.id
            AND saves.user_id = ?
        )', [$authId]);
            }, 'saved')

            // Don't return shouts where either user has blocked the other
            ->whereNotExists(function ($sub) use ($authId) {
                $sub->selectRaw(1)
                    ->from('blocks')
                    ->where(function ($q) use ($authId) {
                        // Current user has blocked shout author
                        $q->where(function ($q) use ($authId) {
                            $q->where('blocks.user_id', $authId)
                                ->whereColumn(
                                    'blocks.blocked_user_id',
                                    'shouts.user_id'
                                );
                        })

                            // Shout author has blocked current user
                            ->orWhere(function ($q) use ($authId) {
                                $q->whereColumn(
                                    'blocks.user_id',
                                    'shouts.user_id'
                                )
                                    ->where('blocks.blocked_user_id', $authId);
                            });
                    });
            })

            ->where(function ($q) use ($authId) {

                // -------------------------------------------------
                // 1. Own shouts
                // -------------------------------------------------
                $q->where(function ($q) use ($authId) {
                    $q->where('shouts.user_id', $authId);
                })

                    // -------------------------------------------------
                    // 2. Shouts belonging to an accessible group
                    // -------------------------------------------------
                    ->orWhere(function ($q) use ($authId) {

                        $q->whereNotNull('shouts.group_id')

                            ->where(function ($q) use ($authId) {

                                // Group owner
                                $q->where('groups.owner_id', $authId)

                                    // Group admin
                                    ->orWhereExists(function ($sub) use ($authId) {
                                        $sub->selectRaw(1)
                                            ->from('group_admins')
                                            ->whereColumn(
                                                'group_admins.group_id',
                                                'groups.id'
                                            )
                                            ->where('group_admins.user_id', $authId);
                                    })

                                    // Group subscriber
                                    ->orWhereExists(function ($sub) use ($authId) {
                                        $sub->selectRaw(1)
                                            ->from('group_users')
                                            ->whereColumn(
                                                'group_users.group_id',
                                                'groups.id'
                                            )
                                            ->where('group_users.user_id', $authId);
                                    });
                            });
                    })

                    // -------------------------------------------------
                    // 3. Normal public shouts from followed users/friends
                    //    BUT only shouts that aren't in a private group
                    // -------------------------------------------------
                    ->orWhere(function ($q) use ($authId) {

                        $q->where('shouts.private', 0)

                            // No private group
                            ->where(function ($q) {
                                $q->whereNull('shouts.group_id')
                                    ->orWhere('groups.private', 0);
                            })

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

                    // -------------------------------------------------
                    // 4. Private shouts from friends
                    //    BUT only if they aren't in a group
                    // -------------------------------------------------
                    ->orWhere(function ($q) use ($authId) {

                        $q->where('shouts.private', 1)

                            // Private shout must not belong to a group
                            ->whereNull('shouts.group_id')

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
    // not friends: all public shouts and any private shouts that logged in user is in
    // friends: all public, private shouts, except private shouts in groups that logged in user is not in
    public function scopeGetShoutsByUser($query, $user_id)
    {

        $authId = auth()->id();

        $query->select([
            'shouts.id',
            \DB::raw($user_id . ' as user_id'),
            'shouts.text',
            'groups.name as group_name',
            'shouts.private',
            'shouts.saves_count',
            'shouts.comments_count',
            'shouts.created_at',
        ])
            ->leftJoin('groups', 'groups.id', '=', 'shouts.group_id')
            ->where('shouts.user_id', $user_id);

        // If you're not logged in or not looking at your own page
        if (! $authId || $authId !== $user_id) {
            $query->where(function ($q) use ($authId) {
                // Public shouts are always visible
                $q->where('shouts.private', 0);

                // Private shouts are visible to logged-in users
                // who own, administer, or subscribe to the group
                if ($authId) {
                    $q->orWhere(function ($q) use ($authId) {
                        $q->where('shouts.private', 1)
                            ->whereNotNull('shouts.group_id')
                            ->where(function ($q) use ($authId) {
                                // Group owner
                                $q->whereExists(function ($sub) use ($authId) {
                                    $sub->selectRaw('1')
                                        ->from('groups')
                                        ->whereColumn('groups.id', 'shouts.group_id')
                                        ->where('groups.owner_id', $authId);
                                })

                                    // Group admin
                                    ->orWhereExists(function ($sub) use ($authId) {
                                        $sub->selectRaw('1')
                                            ->from('group_admins')
                                            ->whereColumn('group_admins.group_id', 'shouts.group_id')
                                            ->where('group_admins.user_id', $authId);
                                    })

                                    // Group subscriber
                                    ->orWhereExists(function ($sub) use ($authId) {
                                        $sub->selectRaw('1')
                                            ->from('group_users')
                                            ->whereColumn('group_users.group_id', 'shouts.group_id')
                                            ->where('group_users.user_id', $authId);
                                    });
                            });
                    });
                }
            });
        }

        // Saved status
        if (! $authId || $authId === $user_id) {
            $query->selectRaw('0 as saved');
        } else {
            $query->selectSub(function ($q) use ($authId) {
                $q->selectRaw('EXISTS(
                SELECT 1 FROM saves
                WHERE saves.shout_id = shouts.id
                AND saves.user_id = ?
            )', [$authId]);
            }, 'saved');
        }

        return $query;
    }


    // shouts on a user's saved_shouts page
    public function scopeGetSavedShouts($query, $user_id)
    {
        $authId = auth()->id();

        $query
            ->select(
                'shouts.id',
                'shouts.user_id',
                'shouts.text',
                'groups.name as group_name',
                'shouts.private',
                'shouts.saves_count',
                'shouts.created_at'
            )
            ->leftJoin('groups', 'groups.id', '=', 'shouts.group_id');

        // Add saved boolean column
        if ($authId === $user_id) {
            $query->selectRaw('1 as saved');
        } else {
            $query->selectSub(function ($q) use ($authId) {
                $q->selectRaw('EXISTS(
                SELECT 1 FROM saves
                WHERE saves.shout_id = shouts.id
                AND saves.user_id = ?
            )', [$authId]);
            }, 'saved');
        }

        // Only return shouts saved by this user
        $query->whereIn('shouts.id', function ($q) use ($user_id) {
            $q->select('saves.shout_id')
                ->from('saves')
                ->where('saves.user_id', $user_id);
        });

        if ($authId) {

            $query->where(function ($q) use ($authId) {

                // Public shouts are always visible
                $q->where('shouts.private', 0)

                    // Apply access rules to private shouts
                    ->orWhere(function ($privateQuery) use ($authId) {

                        $privateQuery->where('shouts.private', 1)
                            ->where(function ($accessQuery) use ($authId) {

                                // Private shouts NOT belonging to a group:
                                // visible to the author or an accepted friend
                                $accessQuery->where(function ($q) use ($authId) {

                                    $q->whereNull('shouts.group_id')
                                        ->where(function ($authorQuery) use ($authId) {

                                            // Own private shouts
                                            $authorQuery->where(
                                                'shouts.user_id',
                                                $authId
                                            )

                                                // Private shouts from accepted friends
                                                ->orWhereExists(function ($friendQuery) use ($authId) {

                                                    $friendQuery->selectRaw('1')
                                                        ->from('friends')
                                                        ->where('friends.accepted', 1)
                                                        ->where(function ($f) use ($authId) {

                                                            $f->where(function ($f2) use ($authId) {
                                                                $f2->whereColumn(
                                                                    'friends.user_id',
                                                                    'shouts.user_id'
                                                                )->where(
                                                                    'friends.friend_user_id',
                                                                    $authId
                                                                );
                                                            })->orWhere(function ($f2) use ($authId) {
                                                                $f2->whereColumn(
                                                                    'friends.friend_user_id',
                                                                    'shouts.user_id'
                                                                )->where(
                                                                    'friends.user_id',
                                                                    $authId
                                                                );
                                                            });
                                                        });
                                                });
                                        });
                                })

                                    // Private shouts belonging to a group:
                                    // group access is mandatory, regardless of friendship
                                    ->orWhere(function ($q) use ($authId) {

                                        $q->whereNotNull('shouts.group_id')
                                            ->where(function ($groupAccess) use ($authId) {

                                                // Group owner
                                                $groupAccess->whereExists(function ($sub) use ($authId) {
                                                    $sub->selectRaw('1')
                                                        ->from('groups')
                                                        ->whereColumn(
                                                            'groups.id',
                                                            'shouts.group_id'
                                                        )
                                                        ->where(
                                                            'groups.owner_id',
                                                            $authId
                                                        );
                                                })

                                                    // Group admin
                                                    ->orWhereExists(function ($sub) use ($authId) {
                                                        $sub->selectRaw('1')
                                                            ->from('group_admins')
                                                            ->whereColumn(
                                                                'group_admins.group_id',
                                                                'shouts.group_id'
                                                            )
                                                            ->where(
                                                                'group_admins.user_id',
                                                                $authId
                                                            );
                                                    })

                                                    // Group subscriber
                                                    ->orWhereExists(function ($sub) use ($authId) {
                                                        $sub->selectRaw('1')
                                                            ->from('group_users')
                                                            ->whereColumn(
                                                                'group_users.group_id',
                                                                'shouts.group_id'
                                                            )
                                                            ->where(
                                                                'group_users.user_id',
                                                                $authId
                                                            );
                                                    });
                                            });
                                    });
                            });
                    });
            });

        } else {
            // Guests can only see public shouts
            $query->where('shouts.private', 0);
        }

        if ($authId) {

            // Exclude shouts from users blocked in either direction
            $query->whereNotExists(function ($blockQuery) use ($authId) {

                $blockQuery->selectRaw('1')
                    ->from('blocks')
                    ->where(function ($q) use ($authId) {

                        // The author blocked the logged-in user
                        $q->where(function ($q2) use ($authId) {
                            $q2->whereColumn(
                                'blocks.user_id',
                                'shouts.user_id'
                            )->where(
                                'blocks.blocked_user_id',
                                $authId
                            );
                        })

                            // The logged-in user blocked the author
                            ->orWhere(function ($q2) use ($authId) {
                                $q2->whereColumn(
                                    'blocks.blocked_user_id',
                                    'shouts.user_id'
                                )->where(
                                    'blocks.user_id',
                                    $authId
                                );
                            });
                    });
            });
        }

        return $query->orderByDesc('shouts.created_at');

    }

    // string search filter for shout.text and shout.user.username
    public function scopeApplySearchFilters(Builder $query, ?string $searchShouts = null, ?string $searchUsers = null): Builder
    {
        // Search shout text
        $query->when(mb_strlen($searchShouts) >= 2, function ($query) use ($searchShouts) {
            $query->where('shouts.text', 'like', '%' . $searchShouts . '%');
        });

        // Search username
        $query->when(mb_strlen($searchUsers) >= 2, function ($query) use ($searchUsers) {
            $query->whereExists(function ($sub) use ($searchUsers) {
                $sub->selectRaw('1')
                    ->from('users')
                    ->whereColumn('users.id', 'shouts.user_id')
                    ->where('users.username', 'like', '%' . $searchUsers . '%');
            });
        });

        return $query;
    }




}
