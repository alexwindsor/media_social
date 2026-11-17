<?php

namespace Tests\Feature\Shouts;

use App\Models\Friend;
use App\Models\Save;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use App\Models\User;
use App\Models\Shout;
use Carbon\Carbon;

class ShoutsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_and_delete_a_shout(): void
    {
        Artisan::call('migrate:fresh');

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 creates a shout
        $response = $this->actingAs($user1)->post('/api/shout', [
            'shout_text' => 'test',
            'private_shout' => false,
        ]);

        // dd($response->getContent());

        $response->assertStatus(200);

        $response->assertJson(fn ($json) =>
        $json
            ->where('id', 1)
            ->where('created_at', fn ($date) =>
            Carbon::hasFormat($date, 'Y-m-d H:i:s')
            )
        );

        // assert shout is created
        $this->assertDatabaseHas('shouts', [
            'user_id' => $user1->id,
            'text' => 'test',
            'private' => 0
        ]);

        // check that User2 cannot delete User1's post
        $response = $this->actingAs($user2)->delete('/api/shout', [
            'shout_id' => 1
        ]);

        $response->assertStatus(403);

        // assert shout is still there created
        $this->assertDatabaseHas('shouts', [
            'user_id' => $user1->id,
            'text' => 'test',
            'private' => 0
        ]);

        // User1 can delete their own post
        $response = $this->actingAs($user1)->delete('/api/shout', [
            'shout_id' => 1
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('shouts', [
            'id' => 1,
            'user_id' => $user1->id
        ]);
    }

    public function test_users_can_make_their_shout_public_or_private_but_not_other_peoples(): void
    {
        Artisan::call('migrate:fresh');

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 creates a public shout
        Shout::factory()->create(['user_id' => 1]);

        // user1 makes the shout private
        $this->actingAs($user1)->post('/api/shout/makePrivate', ['shout_id' => 1]);
        // user2 tries to make the shout public
        $this->actingAs($user2)->post('/api/shout/makePublic', ['shout_id' => 1]);
        $this->assertDatabaseHas('shouts', [
            'id' => 1,
            'private' => 1
        ]);

        // user1 makes the shout public
        $this->actingAs($user1)->post('/api/shout/makePublic', ['shout_id' => 1]);
        // user2 tries to make the shout private
        $this->actingAs($user2)->post('/api/shout/makePrivate', ['shout_id' => 1]);
        $this->assertDatabaseHas('shouts', [
            'id' => 1,
            'private' => 0
        ]);

    }


    public function test_users_see_the_shouts_they_are_supposed_to_in_home_page(): void
    {
        Artisan::call('migrate:fresh');

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 creates a public shout
        Shout::factory()->create([
            'user_id' => $user1->id,
            'text' => 'public shout',
            'private' => false,
            'created_at' => Carbon::now()->subMinute()->format('Y-m-d H:i:s')
        ]);

        // User1 creates a private shout
        Shout::factory()->create([
            'user_id' => $user1->id,
            'text' => 'private shout',
            'private' => true,
            'created_at' => Carbon::now()->subMinutes(2)->format('Y-m-d H:i:s')
        ]);

        // check that if you are not logged in, you can only see the public shout
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals(['public shout'], $shouts);

        // check that user2 can only see the public shout
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals(['public shout'], $shouts);

        // check that user1 can see both shouts
        $this->actingAs($user1);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['public shout', 'private shout'], $shouts);

        // User1 sends a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);
        // User2 accepts friend request
        $this->actingAs($user2)->post('/api/user/approve_friend_request', ['friend_user_id' => $user1->id]);

        // now that $user1 and $user2 are friends check that $user2 can see both posts
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['public shout', 'private shout'], $shouts);

        // User1 then blocks user2
        $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);

        // check that $user2 cannot see $user1's posts
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(0, $shouts);

    }

    public function test_users_see_the_shouts_they_are_supposed_to_in_feed_page(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 creates a public shout
        $this->actingAs($user1)->post('/api/shout', [
            'shout_text' => 'public shout',
            'private_shout' => 0,
        ]);

        // User1 creates a private shout
        $this->actingAs($user1)->post('/api/shout', [
            'shout_text' => 'private shout',
            'private_shout' => 1,
        ]);


        // check that user1 can see both their shouts in their feed
        $this->actingAs($user1);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['public shout', 'private shout'], $shouts);

        // check that user2 can not see any shouts in their feed
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(0, $shouts);

        // User2 follows user1
        $this->actingAs($user2)->post('/api/user/follow', ['following_user_id' => $user1->id]);

        // check that user2 can now see user1's public post but not the private post
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals(['public shout'], $shouts);

        // User1 sends a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);
        // User2 accepts friend request
        $this->actingAs($user2)->post('/api/user/approve_friend_request', ['friend_user_id' => $user1->id]);

        // check that user2 can now see both of user1's posts
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['public shout', 'private shout'], $shouts);

        // User1 then blocks user2
        $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);

        // check that user2 can not see any shouts in their feed
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(0, $shouts);
    }


    public function test_users_see_the_shouts_they_are_supposed_to_in_user_shouts_page(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 creates a public shout
        $shout1 = Shout::factory()->create([
            'user_id' => $user1->id,
            'private' => false,
            'created_at' => Carbon::now()->subMinute()->format('Y-m-d H:i:s')
        ]);
        // User1 creates a private shout
        $shout2 = Shout::factory()->create([
            'user_id' => $user1->id,
            'private' => true,
            'created_at' => Carbon::now()->subMinutes(2)->format('Y-m-d H:i:s')
        ]);

        // test that we only see the public shout when not logged in
        $shouts = Shout::getShoutsByUser($user1->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals([$shout1->id], $shouts);

        // test that user2 only sees the public shout
        $this->actingAs($user2);
        $shouts = Shout::getShoutsByUser($user1->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals([$shout1->id], $shouts);

        // test that user1 sees both shouts
        $this->actingAs($user1);
        $shouts = Shout::getShoutsByUser($user1->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$shout1->id, $shout2->id], $shouts);

        // User1 and user2 become friends
        Friend::factory()->create(['user_id' => $user1->id, 'friend_user_id' => $user2->id,'accepted' => true]);

        // test that user2 can now see both shouts
        $shouts = Shout::getShoutsByUser($user1->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$shout1->id, $shout2->id], $shouts);
    }

    public function test_users_see_the_shouts_they_are_supposed_to_in_saved_shouts_page(): void
    {
        Artisan::call('migrate:fresh');

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create(['username' => 'test_user']);

        // User1 creates a public shout
        $shout1 = Shout::factory()->create([
            'user_id' => $user1->id,
            'text' => 'public shout',
            'private' => false,
            'created_at' => Carbon::now()->subMinute()->format('Y-m-d H:i:s')
        ]);
        // User1 creates a private shout
        $shout2 = Shout::factory()->create([
            'user_id' => $user1->id,
            'text' => 'private shout',
            'private' => true,
            'created_at' => Carbon::now()->subMinutes(2)->format('Y-m-d H:i:s')
        ]);

        // Make user1 and user3 friends
        Friend::factory()->create([
            'user_id' => 1,
            'friend_user_id' => 3,
            'accepted' => true
        ]);


        // user3 saves both of user1's shouts
        Save::factory(1)->create(['user_id' => $user3->id, 'shout_id' => $shout1->id]);
        Save::factory(1)->create(['user_id' => $user3->id, 'shout_id' => $shout2->id]);

        // check that only the public post is visible if not logged in
        $shouts = Shout::getSavedShouts($user3->id);
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals(['public shout'], $shouts);

        // check that only the public post is visible if logged in as user2
        $this->actingAs($user2);
        $shouts = Shout::getSavedShouts($user3->id);
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals(['public shout'], $shouts);

        // check that both posts are visible if logged in as user1
        $this->actingAs($user1);
        $shouts = Shout::getSavedShouts($user3->id);
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['public shout', 'private shout'], $shouts);

        // check that both posts are visible if logged in as user3
        $this->actingAs($user3);
        $shouts = Shout::getSavedShouts($user3->id);
        $shouts = $shouts->pluck('text')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['public shout', 'private shout'], $shouts);
    }


}
