<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Block;
use App\Models\Follow;
use App\Models\Friend;
use App\Models\Shout;
use App\Models\Save;

class DatabaseSeeder extends Seeder
{

    public function run(): void
    {


        User::factory()->create([
            'username' => 'alex',
            'email' => 'alex@test.com',
        ]);

        User::factory(11)->create();

        // RELATIONSHIPS:
        // =======================

        // Friends
        Friend::factory()->create([
            'user_id' => 1,
            'friend_user_id' => 4,
            'accepted' => false
        ]);
        Friend::factory()->create([
            'user_id' => 5,
            'friend_user_id' => 1,
            'accepted' => false
        ]);

        Friend::factory()->create([
            'user_id' => 1,
            'friend_user_id' => 6,
            'accepted' => true
        ]);
        Friend::factory()->create([
            'user_id' => 7,
            'friend_user_id' => 1,
            'accepted' => true
        ]);

        // Follows
        Follow::factory()->create([
            'user_id' => 1,
            'following_user_id' => 8
        ]);
        Follow::factory()->create([
            'user_id' => 8,
            'following_user_id' => 1
        ]);
        Follow::factory()->create([
            'user_id' => 9,
            'following_user_id' => 1
        ]);
        Follow::factory()->create([
            'user_id' => 1,
            'following_user_id' => 10
        ]);

        Block::factory()->create([
            'user_id' => 1,
            'blocked_user_id' => 11
        ]);
        Block::factory()->create([
            'user_id' => 12,
            'blocked_user_id' => 1
        ]);


        // make shouts
        for ($user_id = 1; $user_id <= 12; $user_id++) {
            $num_of_shouts = rand(10, 40);
            Shout::factory($num_of_shouts)->create(['user_id' => $user_id]);
        }


        // make saves
        for ($user_id = 1; $user_id <= 12; $user_id++) {
            // get all shouts that the user can see
            $shouts = Shout::getShouts($user_id)->get();

            $saves_in_10 = rand(1, 10);

            foreach ($shouts as $shout) {
                // skip if the shout was made by this user
                if ($shout->user_id === $user_id) continue;

                // they save one in $saves_in_10 shouts
                if (rand(1, $saves_in_10) === 1) {
                    // save the shout
                    Save::factory(1)->create(['user_id' => $user_id, 'shout_id' => $shout->id]);

                    // increment the saves_count column of the shout
                    $shout = Shout::find($shout->id);
                    $shout->saves_count++;
                    $shout->save();
                }
            }
        }




    }
}
