<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    use HasFactory;

    public $guarded = ['id'];


    public function shout(): BelongsTo
    {
        return $this->belongsTo(Shout::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // a comment can be a reply to another comment on the same shout, recursive model
    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }

}
