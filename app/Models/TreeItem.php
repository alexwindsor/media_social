<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreeItem extends Model
{
    use HasFactory;

    public $guarded = ['id'];


    public function tree(): BelongsTo
    {
        return $this->belongsTo(Tree::class);
    }

    // Items can belong to another 'parent' item, making this a recursive relationship. If it does not have a parent item it means that it is at the top of the tree
    public function tree_item(): BelongsTo
    {
        return $this->belongsTo(TreeItem::class);
    }





}
