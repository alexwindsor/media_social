<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Shout extends Model
{
    use HasFactory;

    protected $guarded = [
        'id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }


    public function scopeGetShouts()
    {
        if (auth()->id()) {
            // if logged in then return all shouts from the user, all public shouts from users that the user is following and public and private shouts from friends
            $visibleShouts = DB::table(DB::raw('(
                SELECT 1 AS source, ' . auth()->id() . ' AS user_id
                UNION SELECT 2 AS source, following_user_id FROM follows
                WHERE user_id = ' . auth()->id() . '
                UNION
                SELECT 3 AS source, friend_user_id
                FROM friends
                WHERE user_id = ' . auth()->id() . '
                UNION SELECT 4 AS source, user_id FROM friends
                WHERE friend_user_id = ' . auth()->id() . ') as visible_shouts
            '));

        $shouts = DB::table('shouts')
            ->join('users', 'shouts.user_id', '=', 'users.id')
            ->joinSub($visibleShouts, 'visible_shouts', function ($join) {
                $join->on('shouts.user_id', '=', 'visible_shouts.user_id');
            })
            ->where(function ($q) {
                $q->where('visible_shouts.source', '!=', 2)
                    ->orWhere('shouts.private', 0);
            })
            ->orderBy('shouts.created_at', 'desc')
            ->select('shouts.id', 'shouts.user_id', 'users.username', 'shouts.text', 'shouts.private', 'shouts.created_at');
        }
        else {
            // if not logged in then show all public shouts from all users
            $shouts = Shout::query()
                ->join('users', 'shouts.user_id', '=', 'users.id')
                ->where('shouts.private', 0)
                ->orderBy('shouts.created_at', 'desc')
                ->select('shouts.id', 'shouts.user_id', 'users.username', 'shouts.text', 'shouts.private', 'shouts.created_at');
        }

        return $shouts;

    }


}
