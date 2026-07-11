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

class ShoutPagesRelationshipsTest extends DuskTestCase
{

    use DatabaseMigrations;

    public function test_home_page(): void
    {

        $this->url = '/';

        // create two users, each with two posts, one public and one private, then open two browser windows side by side
        $this->browseAsTwoUsers(function (Browser $browser1, Browser $browser2) {

            $browser1->scrollIntoView('@user-toggle_2');

            // user1 checks that all the buttons are there
            $browser1->assertMissing('@user-toggle_1');
            $browser1->assertPresent('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            $browser1->assertPresent('@send-friend-request_2');
            $browser1->assertPresent('@follow_2');
            $browser1->assertPresent('@block_2');

            $browser2->scrollIntoView('@user-toggle_1');

            // user2 checks that all the buttons are there
            $browser2->assertMissing('@user-toggle_2');
            $browser2->assertPresent('@user-toggle_1');
            $browser2->click('@user-toggle_1');
            $browser2->assertPresent('@send-friend-request_1');
            $browser2->assertPresent('@follow_1');
            $browser2->assertPresent('@block_1');

            // user1 test follow / unfollow
            // follow
            $browser1->click('@follow_2');
            $browser1->waitUntilMissing('@follow_2')
                ->waitFor('@unfollow_2')
                ->assertVisible('@unfollow_2');
            $this->assertDatabaseHas('follows', ['user_id' => 1, 'following_user_id' => 2]);

            // user2 should see 'follow back'
            $browser2->refresh();
            $browser2->scrollIntoView('@user-toggle_1');
            $browser2->click('@user-toggle_1');
            $browser2->assertVisible('@follow_1')
                ->assertSeeIn('@follow_1', 'Follow back');

            // user2 should see 'follow back'
            $browser2->refresh();
            $browser2->scrollIntoView('@user-toggle_1');
            $browser2->click('@user-toggle_1');
            $browser2->assertVisible('@follow_1')
                ->assertSeeIn('@follow_1', 'Follow');

            // unfollow
            $browser1->click('@unfollow_2');
            $browser1->waitUntilMissing('@unfollow_2')
                ->waitFor('@follow_2')
                ->assertVisible('@follow_2');
            $this->assertDatabaseMissing('follows', ['user_id' => 1, 'following_user_id' => 2]);

            // user1 test send / cancel friend request
            // send friend request
            $browser1->click('@send-friend-request_2');
            $browser1->waitUntilMissing('@send-friend-request_2')
                ->waitFor('@cancel-friend-request_2')
                ->assertVisible('@cancel-friend-request_2');
            $this->assertDatabaseHas('friends', ['user_id' => 1, 'friend_user_id' => 2, 'accepted' => 0]);

            // cancel friend request
            $browser1->click('@cancel-friend-request_2');
            $browser1->waitUntilMissing('@cancel-friend-request_2')
                ->waitFor('@send-friend-request_2')
                ->assertVisible('@send-friend-request_2');
            $this->assertDatabaseMissing('friends', ['user_id' => 1, 'friend_user_id' => 2, 'accepted' => 0]);

            // user1 sends friend request
            $browser1->click('@send-friend-request_2');
            $browser2->refresh();
            $browser2->scrollIntoView('@user-toggle_1');
            $browser2->click('@user-toggle_1');
            $browser2->assertVisible('@accept-friend-request_1');

            // user2 accepts friend request
            $browser2->click('@accept-friend-request_1');
            $browser2->waitFor('@unfriend_1');
            $this->assertDatabaseHas('friends', ['user_id' => 1, 'friend_user_id' => 2, 'accepted' => 1]);

            // user2 sees 'unfriend' button
            $browser2->scrollIntoView('@shout_1');
            $browser2->assertVisible('@unfriend_1');
            $browser2->assertMissing('@friend_1');
            // user2 sees user1's private post
            $browser2->assertVisible('@shout_1');
            $browser1->refresh();
            $browser1->scrollIntoView('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            // user1 sees 'unfriend' button
            $browser1->assertVisible('@unfriend_2');
            // user1 sees user2's private post
            $browser1->assertVisible('@shout_2');

            // user1 unfriends user2
            $browser1->click('@unfriend_2');
            $browser1->waitUntilMissing('@unfriend_2')
                ->waitFor('@send-friend-request_2')
                ->assertVisible('@send-friend-request_2');
            $this->assertDatabaseMissing('friends', ['user_id' => 1, 'friend_user_id' => 2, 'accepted' => 1]);

            // user2 sees send-friend-request
            $browser2->refresh();
            $browser2->scrollIntoView('@user-toggle_1');
            $browser2->click('@user-toggle_1');
            $browser2->assertVisible('@send-friend-request_1');

            // user1 blocks user2
            $browser1->scrollIntoView('@shout_2');
            $browser1->click('@block_2');
            $browser1->waitUsing(5, 100,
                function () {
                    return DB::table('blocks')
                        ->where('user_id', 1)->where('blocked_user_id', 2)->exists();
                }
            );

            // user2 shouts missing
            $browser1->waitUntilMissing('@shout_2');
            // user1 shouts missing
            $browser2->refresh();
            $browser2->assertMissing('@shout_1');
        });

    }


    public function test_feed_page(): void
    {

        $this->url = '/shouts';

        // user1 and user2 are friends
        Friend::create(['user_id' => 1, 'friend_user_id' => 2, 'accepted' => 1]);

        // open two browser windows side by side
        $this->browseAsTwoUsers(function (Browser $browser1, Browser $browser2) {

            // assert that users can see each others public and private shouts
            $browser1->assertPresent('@shout_2');
            $browser1->assertPresent('@shout_4');
            $browser2->assertPresent('@shout_1');
            $browser2->assertPresent('@shout_3');

            // user1 unfriends user2
            $browser1->scrollIntoView('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            Sleep::for(1)->seconds();
            // check that all the correct buttons are there
            $browser1->assertVisible('@unfriend_2');
            $browser1->assertVisible('@block_2');
            $browser1->assertMissing('@friend');
            $browser1->assertMissing('@follow');
            // unfriend
            $browser1->click('@unfriend_2');

            // check that all user2's shouts have gone
            $browser1->waitUntilMissing('@shout_2');
            $browser1->waitUntilMissing('@shout_4');

            // check that all user1's shouts have gone
            $browser2->refresh();
            $browser2->waitUntilMissing('@shout_1');
            $browser2->waitUntilMissing('@shout_3');
            $this->assertDatabaseMissing('friends', ['user_id' => 1, 'friend_user_id' => 2, 'accepted' => 1]);

            Sleep::for(1)->seconds();

            // user1 and user2 are friends
            Friend::create(['user_id' => 1, 'friend_user_id' => 2, 'accepted' => 1]);

            $browser1->refresh();
            $browser2->refresh();

            // user1 blocks user2
            $browser1->scrollIntoView('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            $browser1->click('@block_2');

            // check that all user2's shouts have gone
            $browser1->waitUntilMissing('@shout_2');
            $browser1->waitUntilMissing('@shout_4');

            // check that all user1's shouts have gone
            $browser2->refresh();
            $browser2->waitUntilMissing('@shout_1');
            $browser2->waitUntilMissing('@shout_3');
            $this->assertDatabaseMissing('friends', ['user_id' => 1, 'friend_user_id' => 2, 'accepted' => 1]);

            // user1 is following user2
            $deleted = Block::where('user_id', 1)
                ->where('blocked_user_id', 2)
                ->delete();
            $this->assertEquals(1, $deleted);
            Follow::create(['user_id' => 1, 'following_user_id' => 2]);

            $browser1->refresh();

            // assert that user1 can see user2's public shout but not their private shout
            $browser1->assertPresent('@shout_2');
            $browser1->assertMissing('@shout_4');

            $browser1->scrollIntoView('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            // check that all the correct buttons are there
            $browser1->assertVisible('@send-friend-request_2');
            $browser1->assertVisible('@unfollow_2');
            $browser1->assertVisible('@block_2');

            // user1 unfollows user2
            $browser1->click('@unfollow_2');
            $browser1->waitUntilMissing('@shout_2');
            $browser1->refresh();

            // user1 is following user2
            Follow::create(['user_id' => 1, 'following_user_id' => 2]);

            $browser1->refresh();

            // user1 blocks user2
            $browser1->scrollIntoView('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            $browser1->click('@block_2');
            $browser1->waitUntilMissing('@shout_2');

            // user1 is following user2
            $deleted = Block::where('user_id', 1)
                ->where('blocked_user_id', 2)
                ->delete();
            $this->assertEquals(1, $deleted);


            Follow::create(['user_id' => 1, 'following_user_id' => 2]);

            $browser1->refresh();

            $browser1->scrollIntoView('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            // user1 sends user2 a friend request
            $browser1->click('@send-friend-request_2');
            // check that all the correct buttons are there

            $browser1->waitUntilMissing('@send-friend-request_2');
            $this->assertDatabaseHas('friends', ['user_id' => 1, 'friend_user_id' => 2, 'accepted' => 0]);

            $browser1->assertVisible('@cancel-friend-request_2');
            $browser1->assertVisible('@unfollow_2');
            $browser1->assertVisible('@block_2');
            // user1 cancels the friend request to user2
            $browser1->click('@cancel-friend-request_2');
            $browser1->waitUntilMissing('@cancel-friend-request_2');
            $browser1->assertVisible('@send-friend-request_2');
            $this->assertDatabaseMissing('friends', ['user_id' => 1, 'friend_user_id' => 2]);

            // user1 sends user2 a friend request
            $browser1->click('@send-friend-request_2');

            // user2 is following user1
            Follow::create(['user_id' => 2, 'following_user_id' => 1]);

            // user2 should see an accept-friend-request button
            $browser2->refresh();
            $browser2->scrollIntoView('@user-toggle_1');
            $browser2->click('@user-toggle_1');
            $browser2->assertVisible('@accept-friend-request_1');
            $browser2->click('@accept-friend-request_1');
            // check all the correct buttons are there
            $browser2->waitUntilMissing('@accept-friend-request_1');
            $browser2->assertVisible('@unfriend_1');
            $browser2->assertVisible('@block_1');
            $browser2->assertMissing('@follow_1');
            $browser2->assertMissing('@unfollow_1');
            // check that user2 can see user1's public and private posts
            $browser2->assertPresent('@shout_1');
            $browser2->assertPresent('@shout_3');
            // assert that user1 can see user2's public and private posts
            $browser1->refresh();
            $browser1->assertPresent('@shout_2');
            $browser1->assertPresent('@shout_4');
        });

    }


    public function test_saved_shouts_page(): void
    {

        $this->url = '/user/user1/saved_shouts';

        // create two users, each with two posts, one public and one private, then open two browser windows side by side
        $this->browseAsTwoUsers(function (Browser $browser1, Browser $browser2) {

            // user1 and user2 have no relationship
            // they have saved eachother's public shouts
            Save::create(['user_id' => 1, 'shout_id' => 2]);
            Save::create(['user_id' => 2, 'shout_id' => 1]);

            $browser1->refresh();
            $browser2->refresh();

            // user1 and user2 are both on user1's saved shouts page

            // user1 sees the correct buttons for user2 in his shout
            $browser1->scrollIntoView('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            $browser1->assertVisible('@send-friend-request_2');
            $browser1->assertVisible('@follow_2');
            $browser1->assertVisible('@block_2');

            // user2 sees the correct buttons for user1 in the UserNavigation component
            $browser2->scrollIntoView('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->assertVisible('@send-friend-request_null');
            $browser2->assertVisible('@follow_null');
            $browser2->assertVisible('@block_null');

            // user1 sends user2 a friend request
            $browser1->click('@send-friend-request_2');
            $browser1->waitUntilMissing('@send-friend-request_2');
            $browser1->assertVisible('@cancel-friend-request_2');
            $this->assertDatabaseHas('friends', ['user_id' => 1, 'friend_user_id' => 2, 'accepted' => 0]);
            // user1 cancels the friend request
            $browser1->click('@cancel-friend-request_2');
            $browser1->waitUntilMissing('@cancel-friend-request_2');
            $browser1->assertVisible('@send-friend-request_2');
            $this->assertDatabaseMissing('friends', ['user_id' => 1, 'friend_user_id' => 2]);

            // user1 follows user2
            $browser1->click('@follow_2');
            $browser1->waitUntilMissing('@follow_2');
            $browser1->assertVisible('@unfollow_2');
            $this->assertDatabaseHas('follows', ['user_id' => 1, 'following_user_id' => 2]);
            // user2's follow button should now say 'follow back'
            $browser2->refresh();
            $browser2->scrollIntoView('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->assertSeeIn('@follow_null', 'Follow back');
            // user1 unfollows user2
            $browser1->click('@unfollow_2');
            $browser1->waitUntilMissing('@unfollow_2');
            $browser1->assertVisible('@follow_2');
            $this->assertDatabaseMissing('follows', ['user_id' => 1, 'following_user_id' => 2]);
            // user2 follows user1
            $browser2->click('@follow_null');
            $browser2->waitUntilMissing('@follow_null');
            $browser2->assertVisible('@unfollow_null');
            $this->assertDatabaseHas('follows', ['user_id' => 2, 'following_user_id' => 1]);
            // user1 should see 'follow back' in their follow button
            $browser1->refresh();
            $browser1->scrollIntoView('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            $browser1->assertSeeIn('@follow_2', 'Follow back');
            // user2 unfollows user1
            $browser2->click('@unfollow_null');
            $browser2->waitUntilMissing('@unfollow_null');
            $browser2->assertVisible('@follow_null');
            $this->assertDatabaseMissing('follows', ['user_id' => 2, 'following_user_id' => 1]);

            // user1 sends user2 a friend request
            $browser1->click('@send-friend-request_2');
            $browser1->waitUsing(5, 100,
                function () {
                    return DB::table('friends')
                        ->where('user_id', 1)->where('friend_user_id', 2)->where('accepted', 0)->exists();
                }
            );

            // user2 sees the accept-friend-request button
            $browser2->refresh();
            $browser2->scrollIntoView('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            $browser2->assertVisible('@accept-friend-request_null');
            // user2 accepts user1's friend request
            $browser2->click('@accept-friend-request_null');
            // check that all the right buttons are there now
            $browser2->waitFor('@unfriend_null');
            $browser2->assertMissing('@follow_null');
            $browser2->assertVisible('@block_null');
            $this->assertDatabaseHas('friends', ['user_id' => 1, 'friend_user_id' => 2, 'accepted' => 1]);

            // user1 checks that all the right buttons are there now
            $browser1->refresh();
            $browser1->scrollIntoView('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            $browser1->assertVisible('@unfriend_2');
            $browser1->assertMissing('@follow_2');
            $browser1->assertVisible('@block_2');

            // user2 unfriends user1
            $browser2->click('@unfriend_null');
            // check that all the right buttons are there
            $browser2->waitUntilMissing('@unfriend_null');
            $browser2->assertVisible('@send-friend-request_null');
            $browser2->assertVisible('@follow_null');
            $this->assertDatabaseMissing('friends', ['user_id' => 1, 'friend_user_id' => 2]);

            // user1 checks that all the right buttons are there now
            $browser1->refresh();
            $browser1->scrollIntoView('@user-toggle_2');
            $browser1->click('@user-toggle_2');
            $browser1->assertVisible('@send-friend-request_2');
            $browser1->assertVisible('@follow_2');
            $browser1->assertVisible('@block_2');

            // user1 blocks user2
            $browser1->click('@block_2');
            $browser1->waitUntilMissing('@shout_2');
            $this->assertDatabaseHas('blocks', ['user_id' => 1, 'blocked_user_id' => 2]);

            // assert that user2 cannot now see user1's shouts
            $browser2->refresh();
            $browser2->assertSee('404');

            // delete the block in the database and recreate the saves
            $deleted = Block::where('user_id', 1)
                ->where('blocked_user_id', 2)
                ->delete();
            $this->assertEquals(1, $deleted);


            $browser2->refresh();
            // check that by user1 blocking user2, the saved shout by user2 has gone
            $browser2->assertMissing('@shout_1');

            // put both saves back
            Save::create(['user_id' => 1, 'shout_id' => 2]);
            Save::create(['user_id' => 2, 'shout_id' => 1]);

            $browser2->refresh();
            // now user2 blocks user1
            $browser2->scrollIntoView('@user-toggle_null');
            $browser2->click('@user-toggle_null');
            // assert that user2 is redirected to /shouts
            $browser2->click('@block_null')
                ->waitForLocation('/shouts')
                ->assertPathIs('/shouts');
            $this->assertDatabaseHas('blocks', ['user_id' => 2, 'blocked_user_id' => 1]);

            // check that user2's saved shouts have gone on user1's saved shouts page
            $browser1->refresh();
            $browser1->assertMissing('@shout_2');
        });
    }




}
