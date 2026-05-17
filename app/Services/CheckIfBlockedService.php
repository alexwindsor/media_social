<?php

namespace App\Services;

use App\Models\Block;

class CheckIfBlockedService
{
    public function isBlocked($user_id): void
    {
        // check that there are no block rows
        if (Block::where(function ($query) use ($user_id) {
            $query->where('user_id', auth()->id())
                ->where('blocked_user_id', $user_id);
        })
            ->orWhere(function ($query) use ($user_id) {
                $query->where('user_id', $user_id)
                    ->where('blocked_user_id', auth()->id());
            })
            ->exists()) abort(403);
    }
}