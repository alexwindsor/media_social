<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Block extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = ['id'];


    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }


    public static function isBlocked($user_id)
    {
        $auth_id = auth()->id();

        return Block::where(function ($query) use ($user_id, $auth_id) {
            $query->where('user_id', $auth_id)
                ->where('blocked_user_id', $user_id);
        })
            ->orWhere(function ($query) use ($user_id, $auth_id) {
                $query->where('user_id', $user_id)
                    ->where('blocked_user_id', $auth_id);
            })
            ->exists();
    }


}
