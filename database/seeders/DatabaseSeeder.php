<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Block;
use App\Models\Follow;
use App\Models\Friend;
use App\Models\Shout;

class DatabaseSeeder extends Seeder
{

    public function run(): void
    {

        User::factory()->create([
            'username' => 'alex',
            'email' => 'alex@test.com',
        ]);

        User::factory(29)->create();

        // RELATIONSHIPS:
        // =======================

        // Friends (1)
        Friend::factory()->create([
            'user_id' => 1,
            'friend_user_id' => 2,
            'accepted' => true
        ]);
        Friend::factory()->create([
            'user_id' => 1,
            'friend_user_id' => 12,
            'accepted' => true
        ]);
        Friend::factory()->create([
            'user_id' => 1,
            'friend_user_id' => 3,
            'accepted' => false
        ]);
        Friend::factory()->create([
            'user_id' => 4,
            'friend_user_id' => 1,
            'accepted' => false
        ]);
        Friend::factory()->create([
            'user_id' => 14,
            'friend_user_id' => 1,
            'accepted' => false
        ]);
        Friend::factory()->create([
            'user_id' => 1,
            'friend_user_id' => 15,
            'accepted' => false
        ]);
        Friend::factory()->create([
            'user_id' => 10,
            'friend_user_id' => 1,
            'accepted' => true
        ]);
        Friend::factory()->create([
            'user_id' => 21,
            'friend_user_id' => 1,
            'accepted' => true
        ]);
        // Friends (2)
        Friend::factory()->create([
            'user_id' => 2,
            'friend_user_id' => 9,
            'accepted' => true
        ]);
        Friend::factory()->create([
            'user_id' => 2,
            'friend_user_id' => 10,
            'accepted' => true
        ]);
        Friend::factory()->create([
            'user_id' => 2,
            'friend_user_id' => 11,
            'accepted' => true
        ]);
        Friend::factory()->create([
            'user_id' => 2,
            'friend_user_id' => 20,
            'accepted' => true
        ]);
        Friend::factory()->create([
            'user_id' => 2,
            'friend_user_id' => 13,
            'accepted' => true
        ]);

        // Follows (1)
        Follow::factory()->create([
            'user_id' => 1,
            'following_user_id' => 5
        ]);
        Follow::factory()->create([
            'user_id' => 1,
            'following_user_id' => 7
        ]);
        Follow::factory()->create([
            'user_id' => 7,
            'following_user_id' => 1
        ]);
        Follow::factory()->create([
            'user_id' => 14,
            'following_user_id' => 1
        ]);
        Follow::factory()->create([
            'user_id' => 15,
            'following_user_id' => 1
        ]);
        Follow::factory()->create([
            'user_id' => 25,
            'following_user_id' => 1
        ]);
        // Follows (2)
        Follow::factory()->create([
            'user_id' => 12,
            'following_user_id' => 2
        ]);
        Follow::factory()->create([
            'user_id' => 13,
            'following_user_id' => 2
        ]);
        Follow::factory()->create([
            'user_id' => 2,
            'following_user_id' => 14
        ]);
        Follow::factory()->create([
            'user_id' => 14,
            'following_user_id' => 2
        ]);
        Follow::factory()->create([
            'user_id' => 2,
            'following_user_id' => 15
        ]);

        // Blocks (1)
        Block::factory()->create([
            'user_id' => 1,
            'blocked_user_id' => 8
        ]);
        Block::factory()->create([
            'user_id' => 9,
            'blocked_user_id' => 1
        ]);
        Block::factory()->create([
            'user_id' => 11,
            'blocked_user_id' => 1
        ]);
        Block::factory()->create([
            'user_id' => 1,
            'blocked_user_id' => 13
        ]);
        // Blocks (2)
        Block::factory()->create([
            'user_id' => 2,
            'blocked_user_id' => 21
        ]);

        // shouts
        for ($i = 1; $i <= 30; $i++) {
            Shout::factory(rand(10,40))->create(['user_id' => $i]);
        }

    }
}
