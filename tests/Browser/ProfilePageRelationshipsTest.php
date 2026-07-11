<?php

namespace Tests\Browser;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Friend;
use App\Models\Save;
use App\Models\Shout;
use App\Models\User;
use App\Models\UserPreference;
use App\Models\UserProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Foundation\Testing\DatabaseMigrations;

use Illuminate\Support\Sleep;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ProfilePageRelationshipsTest extends DuskTestCase
{

    use DatabaseMigrations;

    public function test_profile_page(): void
    {

        $this->url = '/user/user1';

        // create two users, each with two posts, one public and one private, then open two browser windows side by side
        $this->browseAsTwoUsers(function (Browser $browser1, Browser $browser2) {

            UserPreference::where('id', 1)->update([
                'show_friends' => '2',
            ]);

            // user1 and user2 have no relationship
            // user1 and user2 are both looking at user1's profile page
            $browser2->scrollIntoView('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->assertVisible('@send-friend-request_null');
            $browser2->assertVisible('@follow_null');
            $browser2->assertVisible('@block_null');

            // user2 follows user1
            $browser2->click('@follow_null');
            $browser2->waitUntilMissing('@follow_null');
            $browser2->assertVisible('@unfollow_null');

            // user1 and user2 should see user2 in user1's follower list
            $browser1->refresh();
            $browser1->assertPresent('@follower_2');
            $browser2->assertPresent('@follower_2');

            // check that user1 can see all the right buttons
            $browser1->scrollIntoView('@follower_2');
            $browser1->click('@user-toggle_follower');
            $browser1->assertVisible('@send-friend-request_follower');
            $browser1->assertVisible('@follow_follower');
            $browser1->assertSeeIn('@follow_follower', 'Follow back');
            $browser1->assertVisible('@block_follower');

            // user2 unfollows user1
            $browser2->click('@unfollow_null');
            $browser2->waitUntilMissing('@unfollow_null');
            $browser2->assertVisible('@follow_null');

            // user1 and user2 should no longer see user2 in user1's follower list
            $browser1->refresh();
            $browser1->assertMissing('@follower_2');
            $browser2->assertMissing('@follower_2');

            // user2 follows user1
            $browser2->click('@follow_null');

            // user1 follows user2
            $browser1->refresh();
            $browser1->scrollIntoView('@follower_2');
            $browser1->click('@user-toggle_follower');
            $browser1->click('@follow_follower');

            // user1 and user2 should see user2 in user1's following list
            $browser1->waitFor('@following_2');
            $browser2->refresh();
            $browser2->assertPresent('@following_2');

            // user1 unfollows user2 from following list
            $browser1->click('@unfollow_follower');
            $browser1->waitFor('@follow_follower');
            // user1 follows user2 from following list
            $browser1->click('@follow_follower');

            // user1 sends a friend request from following list
            $browser1->click('@send-friend-request_follower');
            $browser1->waitFor('@cancel-friend-request_follower');
            $browser1->assertVisible('@unfollow_follower');
            $browser1->assertVisible('@block_follower');
            // check that user2 is now in the friend_request_sent list and all the right buttons are there
            $browser1->assertPresent('@friend_request_sent_2');
            $browser1->click('@user-toggle_friend_request_sent');
            $browser1->assertVisible('@cancel-friend-request_friend_request_sent');
            $browser1->assertVisible('@unfollow_friend_request_sent');
            $browser1->assertVisible('@block_friend_request_sent');
            // user1 cancels the friend request from the friend_request_sent list
            $browser1->click('@cancel-friend-request_friend_request_sent');
            // user1 sends a friend request again from the follower list
            $browser1->waitFor('@send-friend-request_follower');
            $browser1->click('@send-friend-request_follower');
            $browser1->waitFor('@friend_request_sent_2');
            // user1 cancels friend request from the follower list
            $browser1->waitFor('@cancel-friend-request_follower');
            $browser1->click('@cancel-friend-request_follower');
            $browser1->waitUntilMissing('@friend_request_sent_2');
            // user1 sends a friend request again from the following list
            $browser1->click('@user-toggle_following');
            $browser1->waitFor('@send-friend-request_following');
            $browser1->click('@send-friend-request_following');
            $browser1->waitFor('@friend_request_sent_2');
            $browser1->assertVisible('@cancel-friend-request_following');
            // user1 cancels friend request from the following list
            $browser1->click('@cancel-friend-request_following');
            $browser1->waitUntilMissing('@friend_request_sent_2');
            // user1 sends a friend request again from the following list
            $browser1->click('@send-friend-request_following');
            $browser1->waitFor('@friend_request_sent_2');

            // user2 should see the accept_friend_request buttons
            $browser2->waitUsing(5, 100,
                function () {
                    return DB::table('friends')
                        ->where('user_id', 1)->where('friend_user_id', 2)->exists();
                }
            );
            $browser2->refresh();
            $browser2->scrollIntoView('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->assertVisible('@accept-friend-request_null');
            // user2 accepts user1's friend request
            $browser2->click('@accept-friend-request_null');
            // check user2's buttons
            $browser2->waitUntilMissing('@accept-friend-request_null');
            $browser2->scrollIntoView('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->assertVisible('@unfriend_null');
            // check that user2 is missing from the following and followers lists and present in the friends list for both users
            $browser2->assertPresent('@friend_2');
            $browser2->assertMissing('@follower_2');
            $browser2->assertMissing('@following_2');

            $browser1->refresh();
            $browser1->assertPresent('@friend_2');
            $browser1->assertMissing('@follower_2');
            $browser1->assertMissing('@following_2');

            // user1 unfriends user2
            $browser1->scrollTo('@user-toggle_friend');
            $browser1->click('@user-toggle_friend');
            $browser1->click('@unfriend_friend');
            // check that user2 is missing from the friends list for both users
            $browser1->waitUntilMissing('@friend_2');
            $browser2->refresh();
            $browser2->assertMissing('@friend_2');

            // user2 sends user1 a friend request
            $browser2->scrollTo('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->click('@send-friend-request_null');
            // user1 accepts user2 friend request from the friend request received list
            $browser1->refresh();
            $browser1->scrollTo('@friend_request_received_2');
            $browser1->click('@user-toggle_friend_request_received');
            $browser1->click('@accept-friend-request_friend_request_received');
            // check user2 is missing from friend request received list and in the friends list
            $browser1->waitUntilMissing('@friend_request_received_2');
            $browser1->assertPresent('@friend_2');
            $browser2->refresh();
            $browser2->assertMissing('@friend_request_received_2');
            $browser2->assertPresent('@friend_2');
            // user2 unfriends user1
            $browser2->scrollTo('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->click('@unfriend_null');
            // the page refreshes and user2 should now see send_friend_request button
            $browser2->waitUsing(30, 100,
                function () {
                    return DB::table('friends')
                        ->where('user_id', 2)->where('friend_user_id', 1)->doesntExist();
                }
            );
            $browser2->scrollTo('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->assertMissing('@unfriend_null');
            $browser2->assertPresent('@send-friend-request_null');
            $browser2->assertMissing('@friend_2');
            // user2 should be missing from user1's version of the friend list
            $browser1->refresh();
            $browser2->assertMissing('@friend_2');

            // BLOCKS
            // user2 blocks user1
            $browser2->click('@block_null')
                ->waitForLocation('/shouts')
                ->assertPathIs('/shouts');
            // check that user2 is not in user1's blocked list
            $browser1->refresh();
            $browser1->assertMissing('@blocked_2');

            // get rid of block in the database
            $deleted = Block::where('user_id', 2)->where('blocked_user_id', 1)->delete();
            $this->assertEquals(1, $deleted);

            $browser2->visit('/user/user1');

            // user2 sends user1 a friend request
            $browser2->scrollTo('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->click('@send-friend-request_null');
            // user1 blocks user2 from the friend_request_received list
            $browser1->refresh();
            $browser1->scrollTo('@friend_request_received_2');
            $browser1->click('@user-toggle_friend_request_received');
            $browser1->click('@block_friend_request_received');
            // check that user2 is missing from friend_request_received list and now in the blocked list
            $browser1->waitUntilMissing('@friend_request_received_2');
            $browser1->assertPresent('@blocked_2');
            // user1 unblocks user2
            $browser1->click('@user-toggle_blocked');
            $browser1->click('@unblock_2');
            $browser1->waitUntilMissing('@blocked_2');

            // user2 follows user1
            $browser2->refresh();
            $browser2->scrollTo('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->click('@follow_null');
            // user1 follows user2 back and sends a friend request
            $browser1->refresh();
            $browser1->scrollTo('@user-toggle_follower');
            $browser1->click('@user-toggle_follower');
            $browser1->click('@follow_follower');
            $browser1->click('@send-friend-request_follower');
            // user1 blocks user2 from the following list
            $browser1->click('@user-toggle_following');
            $browser1->click('@block_following');
            // check that user2 is missing from the friend_request_received, following and follower lists
            $browser1->waitUntilMissing('@friend_request_sent_2');
            $browser1->assertMissing('@following_2');
            $browser1->assertMissing('@follower_2');
            $browser1->assertpresent('@blocked_2');

            // get rid of block in the database
            $deleted = Block::where('user_id', 1)->where('blocked_user_id', 2)->delete();
            $this->assertEquals(1, $deleted);

            // user2 follows user1 again (just to put user2 back in user1's followers list)
            $browser2->refresh();
            $browser2->scrollTo('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->click('@follow_null');
            // user1 blocks user2 from the follower list
            $browser1->refresh();
            $browser1->scrollTo('@user-toggle_follower');
            $browser1->click('@user-toggle_follower');
            $browser1->click('@block_follower');
            // check that user2 is missing from the follower list and in the blocked list
            $browser1->waitUntilMissing('@follower_2');
            $browser1->assertpresent('@blocked_2');


            // Sleep::for(300)->seconds();



        });

    }



}


// Sleep::for(100)->seconds();