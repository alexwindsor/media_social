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

class UserButtonsOnProfilePagesTest extends DuskTestCase
{

    use DatabaseMigrations;

    public function test_user_buttons_on_profile_pages(): void
    {

        $this->url = '/user/user1';


        Follow::create(['user_id' => 1, 'following_user_id' => 2]);
        Follow::create(['user_id' => 2, 'following_user_id' => 1]);

        // create two users, each with two posts, one public and one private, then open two browser windows side by side
        $this->browseAsTwoUsers(function (Browser $browser1, Browser $browser2) {


            // start with both users following each other so that they can be seen in each others profile page

            // user1 checks that correct buttons are visible
            $browser1->scrollIntoView('@user-toggle_follower_2');
            $browser1->click('@user-toggle_follower_2');
            $browser1->scrollIntoView('@user-toggle_following_2');
            $browser1->click('@user-toggle_following_2');
            $browser1->assertPresent('@send-friend-request_follower_2');
            $browser1->assertPresent('@unfollow_follower_2');
            $browser1->assertPresent('@block_follower_2');

            // user2 checks that correct buttons are visible
            $browser2->scrollIntoView('@follower_user_2');
            $browser2->scrollIntoView('@following_user_2');
            // the toggle button should be missing because user2 is looking at themselves
            $browser2->assertMissing('@user-toggle_follower_2');
            $browser2->assertMissing('@user-toggle_following_2');

            // user1 unfollows by clicking the unfollow button in the follower list
            $browser1->click('@unfollow_follower_2');
            // check that user2 has gone from the following list in both browsers
            $browser1->waitUntilMissing('@following_user_2');
            $browser2->waitUntilMissing('@following_user_2');

            $browser1->assertPresent('@follow_follower_2');
            $browser1->assertSeeIn('@follow_follower_2', 'Follow back');
            // user1 clicks on follow back
            $browser1->click('@follow_follower_2');
            // check that user2 back in the following list in both browsers
            $browser1->waitFor('@following_user_2');
            $browser2->waitFor('@following_user_2');

            // user1 clicks on unfollow in the following list
            $browser1->scrollIntoView('@user-toggle_following_2');
            $browser1->click('@user-toggle_following_2');
            $browser1->click('@unfollow_following_2');
            $browser1->waitFor('@follow_follower_2')->assertSeeIn('@follow_follower_2', 'Follow back');
            // check that user2 has gone from the following list in both browsers
            $browser1->waitUntilMissing('@following_user_2');
            $browser2->waitUntilMissing('@following_user_2');

            // user2 check the buttons in the User component inside the UserNavigation component
            $browser2->scrollIntoView('@user-toggle_null_1');
            $browser2->click('@user-toggle_null_1');
            $browser2->assertPresent('@send-friend-request_null_1');
            $browser2->assertPresent('@unfollow_null_1');
            $browser2->assertPresent('@block_null_1');
            // user2 unfollows user1
            $browser2->click('@unfollow_null_1');
            $browser2->waitFor('@follow_null_1');
            $browser1->waitUntilMissing('@follower_user_2');
            $browser2->waitUntilMissing('@follower_user_2');

            // user2 sends user1 a friend request
            $browser2->click('@send-friend-request_null_1');
            $browser2->waitUntilMissing('@send-friend-request_null_1')
                ->assertPresent('@cancel-friend-request_null_1');
            $browser1->assertPresent('@friend_request_received_user_2');
            $browser1->scrollIntoView('@user-toggle_friend_request_received_2');
            $browser1->click('@user-toggle_friend_request_received_2');
            $browser1->assertPresent('@accept-friend-request_friend_request_received_2');
            $browser1->assertPresent('@follow_friend_request_received_2');
            $browser1->assertPresent('@block_friend_request_received_2');

            // user2 cancels friend request
            $browser2->click('@cancel-friend-request_null_1');
            $browser1->waitUntilMissing('@friend_request_received_user_2');
            $browser2->waitUntilMissing('@cancel-friend-request_null_1')
                ->assertPresent('@send-friend-request_null_1');

            // user2 sends user1 a friend request
            $browser2->click('@send-friend-request_null_1');
            $browser1->waitFor('@user-toggle_friend_request_received_2')
                ->scrollIntoView('@user-toggle_friend_request_received_2');
            $browser1->click('@user-toggle_friend_request_received_2');
            // user1 accepts friend request
            $browser1->click('@accept-friend-request_friend_request_received_2');
            $browser1->waitFor('@friend_user_2')
                ->scrollIntoView('@user-toggle_friend_2');
            $browser1->click('@user-toggle_friend_2');
            $browser1->assertPresent('@unfriend_friend_2');
            $browser1->assertPresent('@block_friend_2');
            $browser2->assertPresent('@friend_user_2');

            $browser2->scrollIntoView('@user-toggle_null_1');
            $browser2->click('@user-toggle_null_1');
            $browser2->assertPresent('@unfriend_null_1');
            $browser2->assertPresent('@block_null_1');

            // user2 unfriends user1
            $browser2->click('@unfriend_null_1');
            $browser2->waitUntilMissing('@friend_user_2');
            $browser1->waitUntilMissing('@friend_user_2');

            $browser2->scrollIntoView('@user-toggle_null_1');
            $browser2->click('@user-toggle_null_1');
            $browser2->assertPresent('@send-friend-request_null_1');
            $browser2->assertPresent('@follow_null_1');
            $browser2->assertPresent('@block_null_1');

            // user2 follows user1 so that user2 appears in user1's profile page
            $browser2->click('@follow_null_1');
            $browser1->waitFor('@follower_user_2');
            $browser1->scrollIntoView('@user-toggle_follower_2');
            $browser1->click('@user-toggle_follower_2');

            // user1 sends user2 a friend request
            $browser1->click('@send-friend-request_follower_2');
            $browser1->waitFor('@friend_request_sent_user_2');
            $browser1->click('@user-toggle_friend_request_sent_2');
            $browser1->assertPresent('@cancel-friend-request_friend_request_sent_2');
            $browser1->assertPresent('@follow_friend_request_sent_2');
            $browser1->assertPresent('@block_friend_request_sent_2');
            $browser1->assertPresent('@cancel-friend-request_follower_2');
            $browser1->assertPresent('@follow_follower_2');
            $browser1->assertPresent('@block_follower_2');
            $browser2->assertPresent('@accept-friend-request_null_1');

            // user1 cancels friend request
            $browser1->click('@cancel-friend-request_friend_request_sent_2');
            $browser2->waitUntilMissing('@accept-friend-request_null_1');
            $browser2->assertPresent('@send-friend-request_null_1');
            $browser1->waitUntilMissing('@friend_request_sent_user_2');
            $browser1->assertMissing('@cancel-friend-request_follower_2');
            $browser1->assertPresent('@send-friend-request_follower_2');

            // user1 sends user2 a friend request
            $browser1->click('@send-friend-request_follower_2');
            // user2 accepts friend request
            $browser2->waitFor('@accept-friend-request_null_1')
                ->click('@accept-friend-request_null_1');
            $browser2->waitFor('@user-toggle_null_1')
                ->click('@user-toggle_null_1');
            $browser2->waitFor('@friend_user_2');
            $browser2->waitFor('@unfriend_null_1');
            $browser2->assertPresent('@block_null_1');
            $browser1->waitFor('@friend_user_2');
            $browser1->scrollIntoView('@user-toggle_friend_2');
            $browser1->click('@user-toggle_friend_2');
            $browser1->assertPresent('@unfriend_friend_2');
            $browser1->assertPresent('@block_friend_2');
            $browser1->assertMissing('@follower_user_2');

            // user1 unfriends user2
            $browser1->click('@unfriend_friend_2');
            $browser1->waitUntilMissing('@friend_user_2');
            $browser2->waitUntilMissing('@friend_user_2');
            $browser2->scrollIntoView('@user-toggle_null_1')
                ->click('@user-toggle_null_1');
            $browser2->assertPresent('@send-friend-request_null_1');
            $browser2->assertPresent('@follow_null_1');
            $browser2->assertPresent('@block_null_1');

            // user2 follows user1 so that user2 appears in user1's profile page
            $browser2->click('@follow_null_1');
            $browser1->waitFor('@follower_user_2');
            $browser1->scrollIntoView('@user-toggle_follower_2');
            $browser1->click('@user-toggle_follower_2');

            // user1 follows user2 back
            $browser1->assertSeeIn('@follow_follower_2', 'Follow back');
            $browser1->click('@follow_follower_2');
            $browser1->waitFor('@unfollow_follower_2');
            $browser1->assertPresent('@following_user_2');
            $browser1->scrollIntoView('@user-toggle_following_2')
                ->click('@user-toggle_following_2');

            // user1 blocks user2
            $browser1->click('@block_following_2');
            $browser1->waitUntilMissing('@following_user_2');
            $browser1->waitUntilMissing('@follower_user_2');
            $browser1->assertPresent('@blocked_user_2');
            $browser1->scrollIntoView('@user-toggle_blocked_2')
                ->click('@user-toggle_blocked_2');

            $browser1->assertPresent('@unblock_2');
            $browser2->assertPathIs('/shouts');

            // user1 unblocks user2
            $browser1->click('@unblock_2');
            $browser1->waitUntilMissing('@blocked_user_2');
            $browser2->visit('/user/user1');
            $browser2->scrollIntoView('@user-toggle_null_1');
            $browser2->click('@user-toggle_null_1');

            // user2 follows and sends a friend request to user1
            $browser2->click('@follow_null_1');
            $browser2->click('@send-friend-request_null_1');
            $browser1->waitFor('@friend_request_received_user_2');
            $browser1->waitFor('@follower_user_2');
            $browser1->scrollIntoView('@user-toggle_follower_2')
                ->click('@user-toggle_follower_2');

            // user2 blocks user1
            $browser2->click('@block_null_1');
            $browser1->waitUntilMissing('@follower_user_2');
            $browser1->waitUntilMissing('@friend_request_received_user_2');
            $browser2->assertPathIs('/shouts');

            // remove the block from the database
            Block::where('user_id', 2)->delete();

            // now we make two more users - user3 is friends with user1 and user4 is following user1 and vice versa
            User::factory()->create(['username' => 'user3', 'password' => 'wordpass']);
            User::factory()->create(['username' => 'user4', 'password' => 'wordpass']);
            Follow::create(['user_id' => 1, 'following_user_id' => 2]);
            Follow::create(['user_id' => 1, 'following_user_id' => 4]);
            Follow::create(['user_id' => 4, 'following_user_id' => 1]);
            Friend::create(['user_id' => 1, 'friend_user_id' => 3, 'accepted' => 1]);


            $browser1->refresh();
            $browser2->visit('/user/user3');

            $browser1->assertPresent('@friend_user_3');
            $browser1->assertPresent('@following_user_2');
            $browser1->scrollIntoView('@user-toggle_following_2')
                ->click('@user-toggle_following_2');
            $browser2->scrollIntoView('@user-toggle_friend_1')
                ->click('@user-toggle_friend_1');
            $browser2->assertSeeIn('@follow_friend_1', 'Follow back');

            // user1 sends user2 a friend request
            $browser1->click('@send-friend-request_following_2');
            $browser2->waitFor('@accept-friend-request_friend_1');
            // user1 cancels friend request
            $browser1->click('@cancel-friend-request_following_2');
            $browser2->waitFor('@send-friend-request_friend_1');
            // user2 follows user1 back
            $browser2->click('@follow_friend_1',);
            $browser2->waitFor('@unfollow_friend_1');
            $browser2->assertMissing('@follow_friend_1');
            $browser1->waitFor('@follower_user_2');
            // user2 unfollows user1
            $browser2->click('@unfollow_friend_1');
            $browser2->waitFor('@follow_friend_1');
            $browser1->waitUntilMissing('@follower_user_2');

            // user2 sends user1 a friend request
            $browser2->click('@send-friend-request_friend_1');
            $browser2->waitFor('@cancel-friend-request_friend_1');
            $browser1->waitFor('@friend_request_received_user_2');
            // user2 cancels friend request
            $browser2->click('@cancel-friend-request_friend_1');
            $browser2->waitFor('@send-friend-request_friend_1');
            $browser1->waitUntilMissing('@friend_request_received_user_2');

            // user2 sends user1 a friend request
            $browser2->click('@send-friend-request_friend_1');
            // user1 accepts friend request
            $browser1->waitFor('@user-toggle_friend_request_received_2')
                ->scrollIntoView('@user-toggle_friend_request_received_2')
                ->click('@user-toggle_friend_request_received_2');
            // user1 accepts user2's friend request
            $browser1->click('@accept-friend-request_friend_request_received_2');
            $browser1->waitFor('@friend_user_2');
            $browser2->assertMissing('@send-friend-request_friend_1');
            $browser2->assertPresent('@unfriend_friend_1');
            // user2 unfriends user1
            $browser2->click('@unfriend_friend_1');
            $browser2->waitUntilMissing('@unfriend_friend_1');
            $browser2->assertPresent('@send-friend-request_friend_1');
            $browser1->waitUntilMissing('@friend_user_2');

            // user2 blocks user1
            $browser2->click('@block_friend_1');
            $browser2->waitUntilMissing('@friend_user_1');
            $browser2->assertPathIs('/user/user3');
            // manually delete block from database
            Block::where('user_id', 2)->delete();

            // now browser2 goes to user4's profile page where the same tests can be done with user1 in the follower and following lists
            $browser2->visit('/user/user4');
            $browser2->waitFor('@follower_user_1');
            $browser2->waitFor('@following_user_1');
            $browser2->scrollIntoView('@user-toggle_follower_1')
                ->click('@user-toggle_follower_1');
            $browser2->assertPresent('@send-friend-request_follower_1');
            $browser2->assertPresent('@follow_follower_1');
            $browser2->assertPresent('@block_follower_1');
            $browser2->scrollIntoView('@user-toggle_following_1')
                ->click('@user-toggle_following_1');
            $browser2->assertPresent('@send-friend-request_following_1');
            $browser2->assertPresent('@follow_following_1');
            $browser2->assertPresent('@block_following_1');

            // user2 follows user1
            $browser2->click('@follow_follower_1');
            $browser2->waitUntilMissing('@follow_follower_1');
            $browser2->waitUntilMissing('@follow_following_1');
            $browser2->assertPresent('@unfollow_follower_1');
            $browser2->assertPresent('@unfollow_following_1');
            // user2 unfollows user1
            $browser2->click('@unfollow_follower_1');
            $browser2->waitUntilMissing('@unfollow_follower_1');
            $browser2->waitUntilMissing('@unfollow_following_1');
            $browser2->assertPresent('@follow_follower_1');
            $browser2->assertPresent('@follow_following_1');
            // user2 follows user1
            $browser2->click('@follow_following_1');
            $browser2->waitUntilMissing('@follow_following_1');
            $browser2->waitUntilMissing('@follow_follower_1');
            $browser2->assertPresent('@unfollow_following_1');
            $browser2->assertPresent('@unfollow_follower_1');
            // user2 unfollows user1
            $browser2->click('@unfollow_following_1');
            $browser2->waitUntilMissing('@unfollow_following_1');
            $browser2->waitUntilMissing('@unfollow_follower_1');
            $browser2->assertPresent('@follow_following_1');
            $browser2->assertPresent('@follow_follower_1');

            // user2 sends user1 a friend request
            $browser2->click('@send-friend-request_follower_1');
            $browser2->waitUntilMissing('@send-friend-request_follower_1');
            $browser2->waitUntilMissing('@send-friend-request_following_1');
            $browser2->assertPresent('@cancel-friend-request_follower_1');
            $browser2->assertPresent('@cancel-friend-request_following_1');
            // user2 cancels friend request
            $browser2->click('@cancel-friend-request_follower_1');
            $browser2->waitUntilMissing('@cancel-friend-request_follower_1');
            $browser2->waitUntilMissing('@cancel-friend-request_following_1');
            $browser2->assertPresent('@send-friend-request_follower_1');
            $browser2->assertPresent('@send-friend-request_following_1');
            // user2 sends user1 a friend request
            $browser2->click('@send-friend-request_following_1');
            $browser2->waitUntilMissing('@send-friend-request_following_1');
            $browser2->waitUntilMissing('@send-friend-request_follower_1');
            $browser2->assertPresent('@cancel-friend-request_following_1');
            $browser2->assertPresent('@cancel-friend-request_follower_1');
            // user2 cancels friend request
            $browser2->click('@cancel-friend-request_following_1');
            $browser2->waitUntilMissing('@cancel-friend-request_following_1');
            $browser2->waitUntilMissing('@cancel-friend-request_follower_1');
            $browser2->assertPresent('@send-friend-request_following_1');
            $browser2->assertPresent('@send-friend-request_follower_1');

            // user2 sends user1 a friend request
            $browser2->click('@send-friend-request_follower_1');
            $browser1->waitFor('@user-toggle_friend_request_received_2')
                ->scrollIntoView('@user-toggle_friend_request_received_2')
                ->click('@user-toggle_friend_request_received_2');
            // user1 accepts user2's friend request
            $browser1->click('@accept-friend-request_friend_request_received_2');
            $browser2->waitUntilMissing('@send-friend-request_following_1');
            $browser2->waitUntilMissing('@send-friend-request_follower_1');
            $browser2->waitUntilMissing('@cancel-friend-request_following_1');
            $browser2->waitUntilMissing('@cancel-friend-request_follower_1');
            $browser2->waitFor('@unfriend_follower_1');
            $browser2->waitFor('@unfriend_following_1');
            // user2 unfriends user1
            $browser2->click('@unfriend_following_1');
            $browser2->waitUntilMissing('@unfriend_following_1');
            $browser2->waitUntilMissing('@unfriend_follower_1');
            $browser2->assertPresent('@send-friend-request_following_1');
            $browser2->assertPresent('@send-friend-request_follower_1');
            $browser2->assertPresent('@follow_following_1');
            $browser2->assertPresent('@follow_follower_1');


            // Sleep::for(30)->minutes();

            // user2 blocks user1
            $browser2->click('@block_follower_1');
            $browser2->waitUntilMissing('@follower_user_1');
            $browser2->waitUntilMissing('@following_user_1');
            $browser2->assertPathIs('/user/user4');

            // manually delete block from database
            Block::where('user_id', 2)->delete();
            $browser2->refresh();
            $browser2->scrollIntoView('@user-toggle_following_1')
                ->click('@user-toggle_following_1');

            // user2 blocks user1
            $browser2->click('@block_following_1');
            $browser2->waitUntilMissing('@follower_user_1');
            $browser2->waitUntilMissing('@following_user_1');
            $browser2->assertPathIs('/user/user4');




            // Sleep::for(30)->minutes();
            // Sleep::for(2)->seconds();






        });

    }


}
