<?php

namespace Tests\Browser;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Friend;
use App\Models\Save;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\DatabaseMigrations;

use Illuminate\Support\Sleep;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class NotificationsTest extends DuskTestCase
{

    use DatabaseMigrations;

    public function test_all_types_of_notifications(): void
    {

        /*


        $this->url = '/';

        // create two users, each with two posts, one public and one private, then open two browser windows side by side
        $this->browseAsTwoUsers(function (Browser $browser1, Browser $browser2) {

            // Sleep::for(1)->seconds();

            Sleep::for(30)->minutes();

            $browser2->scrollIntoView('@user-toggle_1');
            $browser2->click('@user-toggle_1');




            // user2 follows user1
            $browser2->click('@follow_1');
            Sleep::for(1)->seconds();
            // user2 sends user1 a friend request
            $browser2->click('@send-friend-request_1');

            $browser1->refresh();


            // user1 sees the two notifications
            $browser1->scrollIntoView('@notifications-widget-open');
            $browser1->click('@notifications-widget-open');

            // user1 accepts user2's friend request
            $browser1->scrollIntoView('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            $browser1->click('@accept-friend-request_2');

            // user2 saves user1's two shouts
            $browser2->refresh();
            $browser2->scrollIntoView('@save-shout_3');
            $browser2->click('@save-shout_3');
            $browser2->scrollIntoView('@save-shout_1');
            $browser2->click('@save-shout_1');

            Sleep::for(30)->minutes();

        });


        */

    }

}
