<?php

namespace App\Http\Controllers;

use App\Models\TreeItem;
use Illuminate\Http\Request;

class TreeItemController extends Controller
{

    public function getTreeItems(int $tree_id) {
        return TreeItem::where('tree_id', $tree_id)
            ->orderBy('items_id')
            ->orderBy('id')
            ->get(['id', 'items_id', 'title']);
    }

    public function getTreeItem(int $tree_item_id) {

        return TreeItem::where('id', $tree_item_id)
            ->first(['content']);
    }


    public function create(): int
    {
        $fields = request()->validate([
            'tree_id' => 'integer|required',
            'items_id' => 'nullable|integer',
            'title' => 'required|string|max:32',
            'content' => 'nullable|string|max:64',
        ]);

        $item = TreeItem::create([
            'tree_id' => $fields['tree_id'],
            'items_id' => $fields['items_id'],
            'title' => $fields['title'],
            'content' => $fields['content']
        ]);

        return $item->id;
    }

    public function editTreeItem(int $tree_item_id): void
    {
        $fields = request()->validate([
            'title' => ['required', 'string', 'max:32'],
            'content' => ['nullable', 'string', 'max:64'],
        ]);

        TreeItem::where('id', $tree_item_id)
            ->whereHas('tree', function ($query) {
                $query->where('user_id', auth()->id());
            })
            ->update([
                'title' => $fields['title'],
                'content' => $fields['content'],
            ]);
    }

}
