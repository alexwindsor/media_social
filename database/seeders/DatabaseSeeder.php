<?php

namespace Database\Seeders;

use App\Models\Comment;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Block;
use App\Models\Follow;
use App\Models\Friend;
use App\Models\Shout;
use App\Models\Save;
use App\Models\Tree;
use App\Models\TreeItem;

class DatabaseSeeder extends Seeder
{

    // first 10 users will be alex, two, three etc.. then random after 10
    // minimum number here can be 10
    public static int $num_of_users = 100;


    // 1 means making relationships for first 10, 2 means make relationships between user2 and the next 10
    // so if there are 100 users, highest number here can be 10
    public static int $tens_of_users_to_make_relationships_for = 10;

    // number of users to create shouts for
    public static int $num_of_users_to_make_shouts_for = 10;

    // number of users to make groups for
    public static int $num_of_users_to_make_groups_for = 10;



    public function run(): void
    {


        $this->call([
            UserSeeder::class,
            ShoutSeeder::class,
            CommentSeeder::class,
            TreeSeeder::class,
            GroupSeeder::class,
            SavesSeeder::class,
        ]);

    }
}
