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
            'email' => 'alex@test.com'
        ]);

        User::factory(19)->create();

        // friends
        Friend::factory()->create(['user_id' => 1, 'friend_user_id' => 2, 'accepted' => true]);
        Friend::factory()->create(['user_id' => 1, 'friend_user_id' => 3, 'accepted' => false]);
        Friend::factory()->create(['user_id' => 4, 'friend_user_id' => 1, 'accepted' => false]);

        // follows
        Follow::factory()->create(['user_id' => 1, 'following_user_id' => 5]);
        Follow::factory()->create(['user_id' => 1, 'following_user_id' => 7]);
        Follow::factory()->create(['user_id' => 7, 'following_user_id' => 1]);

        // blocks
        Block::factory()->create(['user_id' => 1, 'blocked_user_id' => 8]);
        Block::factory()->create(['user_id' => 9, 'blocked_user_id' => 1]);


        // shouts
        for ($i = 0; $i < 16; $i++) {
            Shout::factory(rand(10,40))->create(['user_id' => $i]);
        }

    }
}
