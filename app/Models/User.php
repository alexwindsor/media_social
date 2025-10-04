<?php

namespace App\Models;

use App\Notifications\CustomResetPassword;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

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



    public function sendPasswordResetNotification($token): void
    {
        // Instead of using the default ResetPassword notification, send your own mailable or notification
        $this->notify(new CustomResetPassword($token));
    }

    public function shouts(): HasMany
    {
        return $this->hasMany(Shout::class);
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


    public function scopeWithRelationshipsFor($query) {

        $auth_user_id = auth()->id();

        $users = DB::table(DB::raw("(
        -- Friends
    SELECT 
        u.id AS id, u.username AS name, CAST(f.friend_user_id AS UNSIGNED) AS friend_user_id, CAST(f.accepted AS UNSIGNED) AS accepted, CAST(NULL AS UNSIGNED) AS follow_user_id, CAST(NULL AS UNSIGNED) AS following_user_id, CAST(NULL AS UNSIGNED) AS blocked_user_id, 1 AS sort_order
    FROM friends f
    JOIN users u ON u.id = 
    CASE 
        WHEN f.user_id = $auth_user_id THEN f.friend_user_id
        ELSE f.user_id
    END
    LEFT JOIN follows fol ON 1=0
    LEFT JOIN blocks b ON 1=0
    WHERE (f.user_id = $auth_user_id OR f.friend_user_id = $auth_user_id)
    AND f.accepted = 1
    UNION
        -- Friend request pending acceptance from logged in user
    SELECT 
        u.id AS user_id,  u.username AS name, CAST(f.friend_user_id AS UNSIGNED) AS friend_user_id, CAST(f.accepted AS UNSIGNED) AS accepted, CAST(fol.user_id AS UNSIGNED) AS follow_user_id, CAST(fol.following_user_id AS UNSIGNED) AS following_user_id, CAST(NULL AS UNSIGNED) AS blocked_user_id, 2 AS sort_order
    FROM friends f
    JOIN users u ON u.id = f.user_id
    LEFT JOIN follows fol ON 1=0
    LEFT JOIN blocks b ON 1=0
    WHERE f.friend_user_id = $auth_user_id AND f.accepted = 0
    UNION
        -- Friend request sent by logged in user
    SELECT 
        u.id AS user_id,  u.username AS name, CAST(f.friend_user_id AS UNSIGNED) AS friend_user_id, CAST(f.accepted AS UNSIGNED) AS accepted, CAST(fol.user_id AS UNSIGNED) AS follow_user_id, CAST(fol.following_user_id AS UNSIGNED) AS following_user_id, CAST(NULL AS UNSIGNED) AS blocked_user_id, 3 AS sort_order
    FROM friends f
    JOIN users u ON u.id = f.friend_user_id
    LEFT JOIN follows fol ON 1=0
    LEFT JOIN blocks b ON 1=0
    WHERE f.user_id = $auth_user_id AND f.accepted = 0
    UNION
        -- Following
    SELECT 
        u.id AS user_id, u.username AS name, CAST(NULL AS UNSIGNED) AS friend_user_id, CAST(NULL AS UNSIGNED) AS accepted, CAST(fol.user_id AS UNSIGNED) AS follow_user_id, CAST(fol.following_user_id AS UNSIGNED) AS following_user_id, CAST(NULL AS UNSIGNED) AS blocked_user_id, 4 AS sort_order
    FROM follows fol
    JOIN users u ON u.id = fol.following_user_id
    WHERE fol.user_id = $auth_user_id AND u.id != $auth_user_id
    UNION
        -- Followers
    SELECT 
        u.id AS user_id, u.username AS name, CAST(NULL AS UNSIGNED) AS friend_user_id, CAST(NULL AS UNSIGNED) AS accepted, CAST(fol.user_id AS UNSIGNED) AS follow_user_id, CAST(fol.following_user_id AS UNSIGNED) AS following_user_id, CAST(NULL AS UNSIGNED) AS blocked_user_id, 5 AS sort_order
    FROM follows fol
    JOIN users u ON u.id = fol.user_id
    WHERE fol.following_user_id = $auth_user_id
    UNION
        -- Blocked
    SELECT 
        u.id AS user_id, u.username AS name, CAST(NULL AS UNSIGNED) AS friend_user_id, CAST(NULL AS UNSIGNED) AS accepted, CAST(NULL AS UNSIGNED) AS follow_user_id, CAST(NULL AS UNSIGNED) AS following_user_id, CAST(b.blocked_user_id AS UNSIGNED) AS blocked_user_id, 6 AS sort_order
    FROM blocks b
    JOIN users u ON u.id = b.blocked_user_id
    WHERE b.user_id = $auth_user_id
) as combined"))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // dd($users);

        $friends = [];
        $friend_acceptance_pending = [];
        $friend_request_sent = [];
        $following = [];
        $followers = [];
        $blocked = [];

        foreach($users as $key => $user) {

            if (! $user->friend_user_id) {
                unset($user->friend_user_id);
                unset($user->accepted);
            }
            if (! $user->follow_user_id) unset($user->follow_user_id);
            if (! $user->following_user_id) unset($user->following_user_id);
            if (! $user->blocked_user_id) unset($user->blocked_user_id);

            $sort_order = $user->sort_order;
            unset($user->sort_order);

            switch ($sort_order) {
                case 1:
                    $friends[] = $user;
                    break;
                case 2:
                    $friend_acceptance_pending[] = $user;
                    break;
                case 3:
                    $friend_request_sent[] = $user;
                    break;
                case 4:
                    $following[] = $user;
                    break;
                case 5:
                    $followers[] = $user;
                    break;
                case 6:
                    $blocked[] = $user;
                    break;
            }

            unset($users[$key]);
        }


        return [
            'friends' => $friends,
            'friend_acceptance_pending' => $friend_acceptance_pending,
            'friend_request_sent' => $friend_request_sent,
            'following' => $following,
            'followers' => $followers,
            'blocked' => $blocked,
            ];

    }







}
