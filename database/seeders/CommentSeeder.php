<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Shout;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CommentSeeder extends Seeder
{

    public function run(): void
    {

        // make a shout for comments
        $shout_for_comments = Shout::factory()->create([
            'user_id' => 1,
            'text' => "This is a shout for testing comments.\n" .  'Est rem sint molestiae in ut nesciunt nostrum. Dolorem ut quibusdam provident.',
            'private' => 0,
            'comments_count' => 8,
            'created_at' => now()->format('Y-m-d H:i:s')
        ]);

        Comment::factory(3)->create([
            'user_id' => 1,
            'shout_id' => $shout_for_comments,
            'comment_id' => null
        ]);

        Comment::factory()->create([
            'user_id' => 1,
            'shout_id' => $shout_for_comments,
            'comment_id' => 1
        ]);

        Comment::factory()->create([
            'user_id' => 2,
            'shout_id' => $shout_for_comments,
            'comment_id' => 4
        ]);

        Comment::factory()->create([
            'user_id' => 2,
            'shout_id' => $shout_for_comments,
            'comment_id' => 5
        ]);

        Comment::factory(2)->create([
            'user_id' => 2,
            'shout_id' => $shout_for_comments,
            'comment_id' => 2
        ]);

        echo "- created shout with comments\n";
        echo "\n";

    }
}
