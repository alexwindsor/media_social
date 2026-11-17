<?php

namespace Database\Seeders;

use App\Models\Tree;
use App\Models\TreeItem;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TreeSeeder extends Seeder
{

    public function run(): void
    {

        // make trees and tree_items for alex

        // three trees
        Tree::factory(2)->create(['user_id' => 1, 'private' => 0]);
        Tree::factory(1)->create(['user_id' => 1, 'private' => 1]);

        // tree items for tree 1
        TreeItem::factory()->create(['tree_id' => 1]);
        TreeItem::factory(3)->create(['tree_id' => 1, 'items_id' => 1]);
        TreeItem::factory(2)->create(['tree_id' => 1, 'items_id' => 2]);
        TreeItem::factory(1)->create(['tree_id' => 1, 'items_id' => 3]);

        // tree items for tree 3
        TreeItem::factory()->create(['tree_id' => 3]);
        TreeItem::factory(3)->create(['tree_id' => 3, 'items_id' => 8]);
        TreeItem::factory(2)->create(['tree_id' => 3, 'items_id' => 9]);
        TreeItem::factory(1)->create(['tree_id' => 3, 'items_id' => 10]);

        echo "- created trees and tree items\n";
        echo "\n";

    }
}
