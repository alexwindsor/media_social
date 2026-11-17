<?php

namespace Database\Seeders;

use App\Models\Block;
use App\Models\Group;
use App\Models\GroupAdmin;
use App\Models\GroupInvite;
use App\Models\GroupUser;
use App\Models\Shout;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class GroupSeeder extends Seeder
{

    public function run(): void
    {

        // make two public and one private groups owned by alex
        Group::factory(2)->create(['private' => false]);
        Group::factory(1)->create(['private' => true]);

        $group_count = 3;

        // make groups for other users
        for ($owner_id = 2; $owner_id <= DatabaseSeeder::$num_of_users_to_make_groups_for; $owner_id++) {

            // only half of users own groups
            if (rand(0, 1) === 0) continue;

            // if a user owns groups then they own between 1 and 6 groups
            $num_of_groups = rand(1, 6);
            Group::factory($num_of_groups)->create(['owner_id' => $owner_id]);
            $group_count = $group_count + $num_of_groups;

        }
        echo "- created groups\n";

        // loop through all the groups we just created
        for ($group_id = 1; $group_id <= $group_count; $group_id++) {

            // loop through all the users that we are making groups for
            for ($user_id = 1; $user_id <= DatabaseSeeder::$num_of_users_to_make_groups_for; $user_id++) {

                // get the owner_id of the group we are currently on
                $group = Group::where('id', $group_id)->first(['owner_id', 'private']);

                // if the user we are currently on is the owner of the group we are on, make shouts from this user to the group
                if ($group->owner_id === $user_id) {
                    Shout::factory(rand(1, 3))->create(['user_id' => $group->owner_id, 'group_id' => $group_id, 'private' => $group->private]);
                    continue;
                }

                // check that the owner of the group and the user we are currently on haven't blocked eachother
                if (Block::where(function ($query) use ($user_id, $group) {
                    $query->where('user_id', $group->owner_id)
                        ->where('blocked_user_id', $user_id);
                })
                    ->orWhere(function ($query) use ($user_id, $group) {
                        $query->where('user_id', $user_id)
                            ->where('blocked_user_id', $group->owner_id);
                    })
                    ->exists()) continue;

                // make it 1 in 5 as to whether the user we are currently on has any relationship with the group
                if (rand(1, 5) > 4) continue;

                // make it one in three as to whether this user is a subscriber, admin or has received an invite to join the group
                // if they are subscribers or admins then make a random number of shouts by this user
                switch (rand(0, 2)) {
                    case 0:
                        GroupUser::create(['group_id' => $group_id, 'user_id' => $user_id]);
                        Shout::factory(rand(1, 3))->create(['user_id' => $user_id, 'group_id' => $group_id, 'private' => $group->private]);
                        break;
                    case 1:
                        GroupAdmin::create(['group_id' => $group_id, 'user_id' => $user_id]);
                        Shout::factory(rand(1, 3))->create(['user_id' => $user_id, 'group_id' => $group_id, 'private' => $group->private]);
                        break;
                    case 2:
                        GroupInvite::create(['group_id' => $group_id, 'user_id' =>  $group->owner_id, 'invited_user_id' => $user_id]);
                        break;
                }
            }

        }

        echo "- created group subscribers, admins, invites and shouts\n";
        echo "\n";



    }
}
