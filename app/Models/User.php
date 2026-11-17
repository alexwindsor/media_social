<?php

namespace App\Models;

use App\Notifications\CustomResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    public $timestamps = false;

    protected $fillable = [
        'username',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];



    private static array $user_fields = [
        'users.id',
        'users.username',
        'users.email',
        'users.created_at',
        'user_profiles.text',
        'user_preferences.shouts_privacy_default',
        'user_preferences.show_email',
        'user_preferences.show_profile',
        'user_preferences.show_friends',
        'user_preferences.show_followers',
        'user_preferences.show_following',
        'user_preferences.show_saves',
    ];

    public function sendPasswordResetNotification($token): void
    {
        // Instead of using the default ResetPassword notification, send your own mailable or notification
        $this->notify(new CustomResetPassword($token));
    }


    // Relationships
    public function shouts(): HasMany
    {
        return $this->hasMany(Shout::class);
    }

    public function saves(): HasMany
    {
        return $this->hasMany(Save::class);
    }

    public function follows(): HasMany
    {
        return $this->hasMany(Follow::class);
    }

    public function friends(): HasMany
    {
        return $this->hasMany(Friend::class);
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class);
    }

    public function userProfile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function userPreference(): HasOne
    {
        return $this->hasOne(UserPreference::class);
    }

    public function trees(): HasMany
    {
        return $this->hasMany(Tree::class);
    }

    public function groupOwner(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    public function groupUsers(): HasMany
    {
        return $this->hasMany(GroupUser::class);
    }

    public function groupAdmins(): HasMany
    {
        return $this->hasMany(GroupAdmin::class);
    }



    // compare the logged in user with another user to see if they are friends, blocked or neither
    protected static function getUserRelationships($user_id) : object | bool
    {

        // send back hard coded if user not logged in
        if (!auth()->check()) {
            return (object) [
                'friends' => 0,
                'friend_request_sent' => 0,
                'friend_request_received' => 0,
                'follower' => 0,
                'following' => 0,
                'blocked' => 0,
            ];
        }

        // no need to check if the people to compare are the same
        if (auth()->id() === $user_id) return false;

        return DB::selectOne('
            SELECT
                (SELECT COUNT(*) 
                 FROM friends 
                 WHERE ((user_id = ' . auth()->id() . ' AND friend_user_id = ' . $user_id . ')
                     OR (user_id = ' . $user_id . ' AND friend_user_id = ' . auth()->id() . '))
                   AND accepted = 1
                ) AS friends,
                (SELECT COUNT(*) 
                 FROM friends 
                 WHERE user_id = ' . auth()->id() . ' 
                   AND friend_user_id = ' . $user_id . '
                   AND accepted = 0
                ) AS friend_request_sent,
                (SELECT COUNT(*) 
                 FROM friends 
                 WHERE user_id = ' . $user_id . ' 
                   AND friend_user_id = ' . auth()->id() . '
                   AND accepted = 0
                ) AS friend_request_received,
                (SELECT COUNT(*) 
                 FROM follows
                 WHERE user_id = ' . $user_id . '
                   AND following_user_id = ' . auth()->id() . '
                ) AS follower,
                (SELECT COUNT(*) 
                 FROM follows
                 WHERE user_id = ' . auth()->id() . '
                   AND following_user_id = ' . $user_id . '
                ) AS following,
                (SELECT COUNT(*) 
                 FROM blocks
                 WHERE ((user_id = ' . auth()->id() . ' AND blocked_user_id = ' . $user_id . ')
                     OR (user_id = ' . $user_id . ' AND blocked_user_id = ' . auth()->id() . '))
                ) AS blocked
        ');
    }

    // get a list of all the friends, followers and users following a particular user
    public static function getUserFriendsFollowersAndFollowing(int $user_id, bool $friends, bool $followers, bool $following): \Illuminate\Support\Collection
    {
        $queries = [];

        /*      Order types:
            1   friends
            2   friend request sent
            3   friend request received
            4   followers
            5   following
            6   blocked by user
        */

        // Friends
        if ($friends) {
            $query = DB::table('users')
                ->select(
                    'users.id', 'users.username',
                    DB::raw('1 as order_type'))
                ->join('friends', function ($join) {
                    $join->on('friends.user_id', '=', 'users.id')
                        ->orOn('friends.friend_user_id', '=', 'users.id');
                })
                ->where('friends.accepted', 1)
                ->where(function ($q) use ($user_id) {
                    $q->where('friends.user_id', $user_id)
                        ->orWhere('friends.friend_user_id', $user_id);
                })
                ->where('users.id', '<>', $user_id)
                ->orderBy('users.username');

            $queries[] = self::addQueriesForWhenUserIsNotOneself($user_id, $query);
        }

        // Friend requests sent (if they are looking at their own profile page)
        if ($user_id === auth()->id()) {
            $queries[] = DB::table('users')
                ->select(
                    'users.id', 'users.username',
                    DB::raw('2 as order_type'))
                ->join('friends', function ($join) {
                    $join->on('friends.user_id', '=', 'users.id')
                        ->orOn('friends.friend_user_id', '=', 'users.id');
                })
                ->where('friends.user_id', $user_id)
                ->where('friends.accepted', 0)
                ->where('users.id', '<>', $user_id)
                ->orderBy('users.username');
        }

        // Friend requests received (if they are looking at their own profile page)
        if ($user_id === auth()->id()) {
            $queries[] = DB::table('users')
                ->select(
                    'users.id', 'users.username',
                    DB::raw('3 as order_type'))
                ->join('friends', function ($join) {
                    $join->on('friends.user_id', '=', 'users.id')
                        ->orOn('friends.friend_user_id', '=', 'users.id');
                })
                ->where('friends.friend_user_id', $user_id)
                ->where('friends.accepted', 0)
                ->where('users.id', '<>', $user_id)
                ->orderBy('users.username');
        }

        // Followers (users who follow the $user_id)
        if ($followers) {
            $query = DB::table('follows')
                ->select('users.id', 'users.username', DB::raw('4 as order_type'))
                ->join('users', 'follows.user_id', '=', 'users.id')
                ->where('follows.following_user_id', $user_id)
                ->orderBy('users.username');

            $queries[] = self::addQueriesForWhenUserIsNotOneself($user_id, $query);
        }

        // Following (users that the $user_id is follow)
        if ($following) {
            $query = DB::table('follows')
                ->select('users.id', 'users.username', DB::raw('5 as order_type'))
                ->join('users', 'follows.following_user_id', '=', 'users.id')
                ->where('follows.user_id', $user_id)
                ->orderBy('users.username');

            $queries[] = self::addQueriesForWhenUserIsNotOneself($user_id, $query);
        }

        // Users that the user has blocked
        // if they are looking at their own profile page
        if ($user_id === auth()->id()) {
            $query = DB::table('blocks')
                ->select('users.id', 'users.username', DB::raw('6 as order_type'))
                ->join('users', 'blocks.blocked_user_id', '=', 'users.id')
                ->where('blocks.user_id', $user_id)
                ->orderBy('users.username');

            $queries[] = self::addQueriesForWhenUserIsNotOneself($user_id, $query);
        }

        // Combine queries
        if (empty($queries)) {
            return collect(); // Return empty collection if no options selected
        }

        $union = array_shift($queries); // take first query

        foreach ($queries as $query) {
            $union->union($query);
        }

        return DB::table(DB::raw("({$union->toSql()}) as combined"))
            ->mergeBindings($union)
            ->orderBy('order_type')
            ->orderBy('username')
            ->get();
    }


    private static function addQueriesForWhenUserIsNotOneself(int $user_id, $query) {
        // if we are not looking at our own profile, we need to know if each of the users returned is a friend, following or follower
        if ($user_id !== auth()->id() && auth()->id()) {
            $query->addSelect(DB::raw("
                CASE
                    WHEN EXISTS (
                        SELECT 1 FROM friends
                        WHERE friends.accepted = 1
                        AND (
                            (friends.user_id = " . auth()->id() . " AND friends.friend_user_id = users.id)
                            OR
                            (friends.friend_user_id = " . auth()->id() . " AND friends.user_id = users.id)
                        )
                    )
                    THEN 'friend'

                    WHEN EXISTS (
                        SELECT 1 FROM friends
                        WHERE friends.accepted = 0
                        AND (
                            (friends.user_id = " . auth()->id() . " AND friends.friend_user_id = users.id)
                        )
                    )
                    THEN 'friend_request_sent'
            
                    WHEN EXISTS (
                        SELECT 1 FROM friends
                        WHERE friends.accepted = 0
                        AND (
                            (friends.user_id = users.id AND friends.friend_user_id = " . auth()->id() . ")
                        )
                    )
                    THEN 'friend_request_received'
            
                    ELSE null
                END AS relationship
            "));

            $query->addSelect(DB::raw("
                CASE
                    WHEN EXISTS (
                        SELECT 1 FROM follows
                        WHERE follows.following_user_id = " . auth()->id() . "
                        AND follows.user_id = users.id
                    )
                    THEN TRUE
                    ELSE FALSE
                END AS follower
            "));

            $query->addSelect(DB::raw("
                CASE
                    WHEN EXISTS (
                        SELECT 1 FROM follows
                        WHERE follows.following_user_id = users.id
                        AND follows.user_id = " . auth()->id() . "
                    )
                    THEN TRUE
                    ELSE FALSE
                END AS following
            "));

            // if we are not looking at our own profile we also need to filter out blocked users
            $query->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('blocks')
                    ->where(function ($block) {
                        $block->where(function ($cond) {
                            $cond->where('blocks.user_id', auth()->id())
                                ->whereColumn('blocks.blocked_user_id', 'users.id');
                        })
                            ->orWhere(function ($cond) {
                                $cond->where('blocks.blocked_user_id', auth()->id())
                                    ->whereColumn('blocks.user_id', 'users.id');
                            });
                    });
            });
        }

        return $query;
    }



    // get user fields by username
    public static function getUserFieldsByUsername(string $username, array $fields)
    {

        if (! count($fields)) return false;

        // check that there are no incorrect field names in the array
        foreach($fields as $field) {
            if (! in_array($field, self::$user_fields)) return false;
        }

        $query = User::query();

        if (in_array('user_profiles.text', $fields)) {
            $query->leftJoin('user_profiles', 'user_profiles.user_id', '=', 'users.id');
        }
        if (preg_grep('/^user_preferences./', $fields)) {
            $query->leftJoin('user_preferences', 'user_preferences.user_id', '=', 'users.id');
        }

        $query->select($fields);

        return $query->where('users.username', $username)->first();

    }



    // get list of relationship / following / follower data for an array of userIds
    public static function getShoutsUserData(array $user_ids): Collection|array
    {

        $auth_id = auth()->id();

        // if not logged in then we don't need to get relationship data
        if (! $auth_id) {
            return User::query()
                ->whereIn('users.id', $user_ids)
                ->select(['users.id', 'users.username'])
                ->get();
        }

        return User::query()
            ->whereIn('users.id', $user_ids)
            ->select([
                'users.id',
                'users.username',

                // relationship
                DB::raw('
            CASE
                WHEN EXISTS (
                    SELECT 1
                    FROM friends
                    WHERE accepted = 1
                    AND (
                        (friends.user_id = ' . (int) $auth_id . '
                         AND friends.friend_user_id = users.id)
                     OR (friends.friend_user_id = ' . (int) $auth_id . '
                         AND friends.user_id = users.id)
                    )
                ) THEN "friend"

                WHEN EXISTS (
                    SELECT 1
                    FROM friends
                    WHERE accepted = 0
                      AND friends.user_id = ' . (int) $auth_id . '
                      AND friends.friend_user_id = users.id
                ) THEN "friend_request_sent"

                WHEN EXISTS (
                    SELECT 1
                    FROM friends
                    WHERE accepted = 0
                      AND friends.friend_user_id = ' . (int) $auth_id . '
                      AND friends.user_id = users.id
                ) THEN "friend_request_received"

                ELSE NULL
            END AS relationship
        '),

                // following
                DB::raw('
            EXISTS (
                SELECT 1
                FROM follows
                WHERE follows.user_id = ' . (int) $auth_id . '
                  AND follows.following_user_id = users.id
            ) AS following
        '),

                // follower (do they follow me?)
                DB::raw('
            EXISTS (
                SELECT 1
                FROM follows
                WHERE follows.user_id = users.id
                  AND follows.following_user_id = ' . (int) $auth_id . '
            ) AS follower
        ')
            ])
            ->get();
    }


    // if a user is followed by or receives a friend request from someone when they are on their own profile page,
    // we need to retrieve the username and relationship data so that user can be added to the list
    public function getUsernameAndRelationships() : array
    {

        $fields = request()->validate(
            [
                'user_id' => ['required', 'integer'],
                'data' => ['required', 'string', 'in:friends,follows']
            ]);

        $user_id = $fields['user_id'];
        $auth_id = auth()->id();
        if ($fields['data'] === 'friends') {

            return User::query()
                ->select(
                    'users.username',
                    'friends.user_id',
                    'friends.friend_user_id'
                )
                ->leftJoin('friends', function ($join) use ($user_id, $auth_id) {
                    $join->where(function ($query) use ($user_id, $auth_id) {
                        $query->where('friends.user_id', $auth_id)
                            ->where('friends.friend_user_id', $user_id);
                    })->orWhere(function ($query) use ($user_id, $auth_id) {
                        $query->where('friends.friend_user_id', $auth_id)
                            ->where('friends.user_id', $user_id);
                    });
                })
                ->where('users.id', $user_id)
                ->first()
                ->toArray();
        }

        $username = User::whereKey($user_id)->value('username');

        return [
            'username'  => $username,
            'following' => Follow::where('user_id', $auth_id)
                ->where('following_user_id', $user_id)
                ->exists(),

            'follower'  => Follow::where('user_id', $user_id)
                ->where('following_user_id', $auth_id)
                ->exists(),
        ];

    }

    public static function getUserInfoForUserNavigation(string $username)
    {
        // if the user is looking at their own page
        if ($username === auth()->user()?->username) {
            return (object) ['id' => auth()->id(), 'username' => $username, 'show_saves' => true];
        }

        $user_data = self::getUserFieldsByUsername($username, [
            'users.id',
            'user_preferences.show_saves'
        ]);
        // if there is no such user then abort
        if (! $user_data) abort(404);

        // 404 if user and auth are blocked
        if (auth()->id() && Block::isBlocked($user_data->id)) abort(404);

        // get relationship data for UserNavigation component
        $relationships = self::getUserRelationships($user_data->id);

        $relationship = '';
        if ($relationships->friends) $relationship = 'friend';
        if ($relationships->friend_request_sent) $relationship = 'friend_request_sent';
        if ($relationships->friend_request_received) $relationship = 'friend_request_received';

        // return the full user object
        return (object) [
            'id' => $user_data->id,
            'username' => $username,
            'show_saves' => $user_data->show_saves,
            'relationship' => $relationship,
            'follower' => $relationships->follower,
            'following' => $relationships->following
        ];


    }


    public function scopeEligibleForGroupInvite(Builder $query, Group $group): Builder
    {

        $authId = auth()->id();

        return $query
            // Exclude the group owner
            ->where('users.id', '<>', $group->owner_id)

            // Only accepted friends of the inviting user
            ->whereExists(function ($query) use ($authId) {
                $query->selectRaw('1')
                    ->from('friends')
                    ->where('friends.accepted', 1)
                    ->where(function ($query) use ($authId) {
                        $query->where(function ($query) use ($authId) {
                            $query->where('friends.user_id', $authId)
                                ->whereColumn('friends.friend_user_id', 'users.id');
                        })
                            ->orWhere(function ($query) use ($authId) {
                                $query->where('friends.friend_user_id', $authId)
                                    ->whereColumn('friends.user_id', 'users.id');
                            });
                    });
            })

            // Exclude users already invited
            ->whereNotExists(function ($query) use ($group) {
                $query->selectRaw('1')
                    ->from('group_invites')
                    ->where('group_invites.group_id', $group->id)
                    ->whereColumn('group_invites.invited_user_id', 'users.id');
            })

            // Exclude existing group admins
            ->whereNotExists(function ($query) use ($group) {
                $query->selectRaw('1')
                    ->from('group_admins')
                    ->where('group_admins.group_id', $group->id)
                    ->whereColumn('group_admins.user_id', 'users.id');
            })

            // Exclude existing group subscribers
            ->whereNotExists(function ($query) use ($group) {
                $query->selectRaw('1')
                    ->from('group_users')
                    ->where('group_users.group_id', $group->id)
                    ->whereColumn('group_users.user_id', 'users.id');
            })

            // Exclude anyone blocked by the owner, or who has blocked the owner
            ->whereNotExists(function ($query) use ($group) {
                $query->selectRaw('1')
                    ->from('blocks')
                    ->where(function ($query) use ($group) {
                        $query->where(function ($query) use ($group) {
                            $query->where('blocks.user_id', $group->owner_id)
                                ->whereColumn('blocks.blocked_user_id', 'users.id');
                        })
                            ->orWhere(function ($query) use ($group) {
                                $query->where('blocks.blocked_user_id', $group->owner_id)
                                    ->whereColumn('blocks.user_id', 'users.id');
                            });
                    });
            });
    }

}
