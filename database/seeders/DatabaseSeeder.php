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

    private int $num_of_shouts_to_create = 20; // number of users to create shouts for

    public function run(): void
    {

        User::factory()->create(['username' => 'alex', 'email' => 'alex@example.com', 'password' => 'password']);

        $usernames = ['two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten'];

        foreach ($usernames as $username) {
            User::factory()->create(['username' => $username, 'email' => $username . '@example.com']);
        }

        User::factory(90)->create();

        echo "- created users\n";

        // RELATIONSHIPS:
        // =======================

        for ($user_id = 1; $user_id <= 10; $user_id++) {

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

        echo "- created relationships\n";

        // make shouts
        for ($user_id = 1; $user_id <= $this->num_of_shouts_to_create; $user_id++) {
            $num_of_shouts = rand(10, 40);
            Shout::factory($num_of_shouts)->create(['user_id' => $user_id]);
        }

        echo "- created shouts\n";

        // make saves
        for ($user_id = 1; $user_id <= $this->num_of_shouts_to_create; $user_id++) {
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

        echo "- created saves\n";




    }
}
