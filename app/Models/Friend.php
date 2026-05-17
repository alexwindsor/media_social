<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Friend extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }


    public static function isFriendsWith($user_id)
    {
        $auth_id = auth()->id();

        return Friend::where(function ($query) use ($user_id, $auth_id) {
            $query->where('user_id', $auth_id)
                ->where('friend_user_id', $user_id)
                ->where('accepted', true);
        })
            ->orWhere(function ($query) use ($user_id, $auth_id) {
                $query->where('user_id', $user_id)
                    ->where('friend_user_id', $auth_id)
                    ->where('accepted', true);
            })
            ->exists();
    }



}
