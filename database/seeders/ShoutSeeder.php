<?php

namespace Database\Seeders;

use App\Models\Save;
use App\Models\Shout;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ShoutSeeder extends Seeder
{

    public function run(): void
    {

        // make shouts
        for ($user_id = 1; $user_id <= DatabaseSeeder::$num_of_users_to_make_shouts_for; $user_id++) {
            $num_of_shouts = rand(10, 40);
            Shout::factory($num_of_shouts)->create(['user_id' => $user_id]);
        }

        echo "- created shouts\n";
        echo "\n";

    }
}
