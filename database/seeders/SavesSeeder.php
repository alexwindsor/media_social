<?php

namespace Database\Seeders;

use App\Models\Save;
use App\Models\Shout;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SavesSeeder extends Seeder
{

    public function run(): void
    {

        // make saves
        for ($user_id = 1; $user_id <= DatabaseSeeder::$num_of_users_to_make_shouts_for; $user_id++) {
            // get all shouts that the user can see
            $shouts = Shout::getShouts($user_id)->get();

            $saves_in_10 = rand(1, 10);

            foreach ($shouts as $shout) {
                // skip if the shout was made by this user
                if ($shout->user_id === $user_id) continue;

                // they save one in $saves_in_10 shouts
                if (rand(1, $saves_in_10) === 1) {
                    // save the shout
                    Save::factory()->create(['user_id' => $user_id, 'shout_id' => $shout->id]);

                    // increment the saves_count column of the shout
                    $shout = Shout::find($shout->id);
                    $shout->saves_count++;
                    $shout->save();
                }
            }
        }

        echo "- created saves\n";
        echo "\n";

    }
}
