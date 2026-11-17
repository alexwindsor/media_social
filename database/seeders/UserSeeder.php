<?php

namespace Database\Seeders;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Friend;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{

    public function run(): void
    {

        User::factory()->create(['username' => 'alex', 'email' => 'alex@example.com', 'password' => 'password']);

        $usernames = ['two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten'];

        foreach ($usernames as $username) {
            User::factory()->create(['username' => $username, 'email' => $username . '@example.com']);
        }

        User::factory(DatabaseSeeder::$num_of_users - 10)->create();
        echo "- created users\n";

        for ($user_id = 1; $user_id <= DatabaseSeeder::$tens_of_users_to_make_relationships_for; $user_id++) {

            $other_user_id = ($user_id - 1) * 10;

            // Friend request sent
            Friend::factory()->create([
                'user_id' => $user_id,
                'friend_user_id' => $other_user_id + 2,
                'accepted' => false
            ]);
            // Friend request received
            Friend::factory()->create([
                'user_id' => $other_user_id + 3,
                'friend_user_id' => $user_id,
                'accepted' => false
            ]);
            // friend
            Friend::factory()->create([
                'user_id' => $user_id,
                'friend_user_id' => $other_user_id + 4,
                'accepted' => true
            ]);
            // friend
            Friend::factory()->create([
                'user_id' => $other_user_id + 5,
                'friend_user_id' => $user_id,
                'accepted' => true
            ]);
            // following & follower
            Follow::factory()->create([
                'user_id' => $user_id,
                'following_user_id' => $other_user_id + 6
            ]);
            Follow::factory()->create([
                'user_id' => $other_user_id + 6,
                'following_user_id' => $user_id
            ]);
            // follower
            Follow::factory()->create([
                'user_id' => $other_user_id + 7,
                'following_user_id' => $user_id
            ]);
            // following
            Follow::factory()->create([
                'user_id' => $user_id,
                'following_user_id' => $other_user_id + 8
            ]);
            // blocked them
            Block::factory()->create([
                'user_id' => $user_id,
                'blocked_user_id' => $other_user_id + 9
            ]);
            // they blocked
            Block::factory()->create([
                'user_id' => $other_user_id + 10,
                'blocked_user_id' => $user_id
            ]);
        }

        // make loads of friends for me
        for ($user_id = 11; $user_id <= DatabaseSeeder::$tens_of_users_to_make_relationships_for * 10; $user_id++) {

            if (rand(1, 6) < 6) continue;

            Friend::factory()->create([
                'user_id' => 1,
                'friend_user_id' => $user_id,
                'accepted' => true
            ]);

        }

        echo "- created relationships\n";
        echo "\n";

    }
}
