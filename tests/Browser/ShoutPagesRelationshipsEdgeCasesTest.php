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

class ShoutPagesRelationshipsEdgeCasesTest extends DuskTestCase
{

    use DatabaseMigrations;

    public function test_home_page(): void
    {


        $this->createTables();



        $this->browse(function (Browser $browser) {

            $browser->loginAs(User::find(1))->visit('/');

            // simulate user2 making a friend request to user1
            Friend::create(['user_id' => 2, 'friend_user_id' => 1, 'accepted' => 0]);
            // user1 has not refreshed their page and so will still see the button for 'send friend request'
            $browser->scrollIntoView('@user-toggle_2');
            $browser->click('@user-toggle_2');
            // user1 clicks on 'send friend request'
            $browser->click('@send-friend-request_2');
            // most sensible action is that user2's friend request is assumed accepted, unfriend button appears and follow button disappears

            // Sleep::for(1000)->seconds();

        });

    }


    public function test_feed_page(): void
    {


    }


    public function test_saved_shouts_page(): void
    {

    }




}
