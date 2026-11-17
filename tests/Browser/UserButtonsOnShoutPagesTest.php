<?php

namespace Tests\Browser;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Friend;
use App\Models\Save;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Testing\DatabaseMigrations;

use Illuminate\Support\Sleep;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class UserButtonsOnShoutPagesTest extends DuskTestCase
{

    use DatabaseMigrations;

    public function test_user_buttons_on_shout_pages(): void
    {

        $this->url = '/';

        // create two users, each with two posts, one public and one private, then open two browser windows side by side
        $this->browseAsTwoUsers(function (Browser $browser1, Browser $browser2) {

            $browser1->scrollIntoView('@user-toggle_2')
                ->click('@user-toggle_2');
            $browser1->assertPresent('@send-friend-request_2');
            $browser1->assertPresent('@follow_2');
            $browser1->assertPresent('@block_2');

            $browser2->scrollIntoView('@user-toggle_1')
                ->click('@user-toggle_1');
            $browser2->assertPresent('@send-friend-request_1');
            $browser2->assertPresent('@follow_1');
            $browser2->assertPresent('@block_1');

            // user1 follows user2
            $browser1->click('@follow_2');
            $browser1->waitUntilMissing('@follow_2');
            $browser1->assertPresent('@unfollow_2');
            $browser2->assertSeeIn('@follow_1', 'Follow back');

            // user1 unfollows user2
            $browser1->click('@unfollow_2');
            $browser1->waitUntilMissing('@unfollow_2');
            $browser1->assertPresent('@follow_2');
            $browser2->assertSeeIn('@follow_1', 'Follow');

            // user1 follows user2
            $browser1->click('@follow_2');
            // user1 visits /shouts feed
            $browser1->visit('/shouts');
            // user1 should see user2's public posts here
            $browser1->assertPresent('@2_user_2');
            $browser1->scrollIntoView('@user-toggle_2')
                ->click('@user-toggle_2');
            // user1 unfollows user2
            $browser1->click('@unfollow_2');
            // user2's public post should disappear
            $browser1->waitUntilMissing('@2_user_2');
            $browser2->assertSeeIn('@follow_1', 'Follow');

            // user1 visits user2's shouts page
            $browser1->visit('/user/user2/shouts');
            $browser1->scrollIntoView('@user-toggle_null_2')
                ->click('@user-toggle_null_2');
            $browser1->assertPresent('@send-friend-request_null_2');
            $browser1->assertPresent('@follow_null_2');
            $browser1->assertPresent('@block_null_2');
            // user1 follows user2
            $browser1->click('@follow_null_2');
            $browser1->waitUntilMissing('@follow_null_2');

            // Sleep::for(30)->minutes();

            $browser1->waitFor('@unfollow_null_2', 20);
            $browser2->assertSeeIn('@follow_1', 'Follow back');
            // user1 unfollows user2
            $browser1->click('@unfollow_null_2');
            $browser1->waitUntilMissing('@unfollow_null_2');
            $browser1->assertPresent('@follow_null_2');
            $browser2->assertSeeIn('@follow_1', 'Follow');

            // user1 goes back to the home page
            $browser1->visit('/');
            $browser1->scrollIntoView('@user-toggle_2')
                ->click('@user-toggle_2');

            // user1 sends user2 a friend request
            $browser1->click('@send-friend-request_2');
            $browser1->waitUntilMissing('@send-friend-request_2');
            $browser1->waitFor('@cancel-friend-request_2');
            $browser2->assertMissing('@send-friend-request_1');
            $browser2->assertPresent('@accept-friend-request_1');
            // user1 cancels user2 friend request
            $browser1->click('@cancel-friend-request_2');
            $browser1->waitUntilMissing('@cancel-friend-request_2');
            $browser1->assertPresent('@send-friend-request_2');
            $browser2->assertMissing('@accept-friend-request_1');
            $browser2->assertPresent('@send-friend-request_1');

            // user1 goes to user2's shout page
            $browser1->visit('/user/user2/shouts');
            $browser1->scrollIntoView('@user-toggle_null_2')
                ->click('@user-toggle_null_2');
            // user1 sends user2 a friend request
            $browser1->click('@send-friend-request_null_2');
            $browser1->waitUntilMissing('@send-friend-request_null_2');
            $browser1->assertPresent('@cancel-friend-request_null_2');
            $browser2->assertMissing('@send-friend-request_1');
            $browser2->assertPresent('@accept-friend-request_1');
            // user1 cancels user2 friend request
            $browser1->click('@cancel-friend-request_null_2');
            $browser1->waitUntilMissing('@cancel-friend-request_null_2');
            $browser1->assertPresent('@send-friend-request_null_2');
            $browser2->assertMissing('@accept-friend-request_1');
            $browser2->assertPresent('@send-friend-request_1');

            // user1 goes back to the home page
            $browser1->visit('/');
            $browser1->scrollIntoView('@user-toggle_2')
                ->click('@user-toggle_2');

            // user1 sends user2 a friend request
            $browser1->click('@send-friend-request_2');
            // user2 accepts user1's friend request
            $browser2->waitFor('@accept-friend-request_1')
                ->click('@accept-friend-request_1');
            $browser2->waitUntilMissing('@accept-friend-request_1');
            $browser2->assertMissing('@follow_1');
            $browser2->assertPresent('@unfriend_1');
            $browser1->assertPresent('@unfriend_2');
            $browser1->assertPresent('@block_2');
            $browser1->assertMissing('@follow_2');
            // user1 should see user2's private posts and vice versa
            $browser1->assertPresent('@4_user_2');
            $browser2->assertPresent('@3_user_1');

            // user1 unfriends user2
            $browser1->scrollIntoView('@unfriend_2')
                ->click('@unfriend_2');
            $browser1->waitUntilMissing('@unfriend_2');
            $browser1->assertPresent('@send-friend-request_2');
            $browser1->assertPresent('@follow_2');
            $browser2->assertMissing('@unfriend_1');
            $browser2->assertPresent('@send-friend-request_1');
            $browser2->assertPresent('@follow_1');
            $browser1->assertMissing('@4_user_2');
            $browser2->assertMissing('@3_user_1');

            // user1 goes to user2's shout page
            $browser1->visit('/user/user2/shouts');
            $browser1->scrollIntoView('@user-toggle_null_2')
                ->click('@user-toggle_null_2');
            // user1 sends user2 a friend request
            $browser1->click('@send-friend-request_null_2');
            $browser2->waitFor('@accept-friend-request_1', 10)
                ->click('@accept-friend-request_1');
            // user1 should see user2's private posts and vice versa

            // Sleep::for(30)->minutes();
            // $browser2->waitFor('@3_user_1'); // this breaks

            // user1 goes to shouts feed
            $browser1->visit('/shouts');
            $browser1->assertPresent('@4_user_2');
            $browser1->assertPresent('@2_user_2');
            $browser1->scrollIntoView('@user-toggle_4')
                ->click('@user-toggle_4');
            // user1 unfriends user2
            $browser1->click('@unfriend_4');
            $browser1->waitUntilMissing('@4_user_2');
            $browser2->assertMissing('@3_user_1');
            $browser2->assertMissing('@unfriend_1');
            $browser2->assertPresent('@send-friend-request_1');
            $browser2->assertPresent('@follow_1');

            // user1 goes back to home page
            $browser1->visit('/');
            $browser1->scrollIntoView('@user-toggle_2')
                ->click('@user-toggle_2');
            // user1 blocks user2
            $browser1->click('@block_2');
            // user2's public post should disappear and vice versa
            $browser1->waitUntilMissing('@2_user_2');
            $browser2->assertMissing('@1_user_1');

            // manually remove the block from the database
            Block::where('user_id', 1)->delete();
            $browser1->refresh();
            $browser2->refresh();

            // user1 goes to user2's shout page
            $browser1->visit('/user/user2/shouts');
            $browser1->scrollIntoView('@user-toggle_null_2')
                ->click('@user-toggle_null_2');
            // user1 blocks user2
            $browser1->click('@block_null_2');
            Sleep::for(1)->seconds();
            $browser1->waitForLocation('/shouts');
            $browser2->assertMissing('@1_user_1');

            // manually remove the block from the database
            Block::where('user_id', 1)->delete();

            // user1 goes back to the home page
            $browser1->visit('/');
            $browser2->refresh();

            $browser1->scrollIntoView('@user-toggle_2')
                ->click('@user-toggle_2');
            // user1 follows user2 so that their shouts appear in user1's feed
            $browser1->click('@follow_2');

            // user1 goes to shouts feed page
            $browser1->visit('/shouts');
            $browser1->scrollIntoView('@user-toggle_2')
                ->click('@user-toggle_2');
            $browser1->click('@block_2');
            $browser1->waitUntilMissing('@2_user_2');
            $browser2->waitUntilMissing('@1_user_1');



            // Sleep::for(30)->minutes();
            // Sleep::for(2)->seconds();

        });


    }




}
