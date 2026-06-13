<?php

namespace Tests\Feature\Relationships;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Friend;

class FriendsTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_send_and_cancel_friend_request(): void
    {
        $user1 = User::factory()->create(['email_verified_at' => now()]);
        $user2 = User::factory()->create(['email_verified_at' => now()]);

        // user1 sends user2 a friend request
        $response = $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);
        $response->assertStatus(200);

        // assert database has expected row
        $this->assertDatabaseHas('friends', ['user_id' => $user1->id, 'friend_user_id' => $user2->id, 'accepted' => 0]);

        // Send another friend request - check that it doesn't make an error
        $response = $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);
        $response->assertStatus(200);

        // check that a new row hasn't been created
        $this->assertSame(1,
            Friend::where('user_id', $user1->id)->where('friend_user_id', $user2->id)->count()
        );

        // Cancel friend request
        $response = $this->actingAs($user1)->post('/api/user/cancel_friend_request', ['friend_user_id' => $user2->id]);
        $response->assertStatus(200);
        // check the row is now gone
        $this->assertDatabaseMissing('friends', ['user_id' => $user1->id, 'friend_user_id' => $user2->id, 'accepted' => 1]);

        // cancel friend request again - check no errors
        $response = $this->actingAs($user1)->post('/api/user/cancel_friend_request', ['friend_user_id' => $user2->id]);
        $response->assertStatus(200);

        // user1 sends user2 a friend request
        $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);

        // user2 tries to send user1 a friend request - check no errors
        $response = $this->actingAs($user2)->post('/api/user/send_friend_request', ['friend_user_id' => $user1->id]);
        $response->assertStatus(200);

        // check no new row is created in the database
        $this->assertSame(1,
            Friend::where('user_min', $user1->id)->where('user_max', $user2->id)->count()
        );
    }

    public function test_users_can_accept_friend_requests_and_unfriend()
    {
        $user1 = User::factory()->create(['email_verified_at' => now()]);
        $user2 = User::factory()->create(['email_verified_at' => now()]);

        // User1 sends user2 a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);

        // User2 accepts friend request
        $response = $this->actingAs($user2)->post('/api/user/approve_friend_request', ['friend_user_id' => $user1->id]);
        $response->assertStatus(200);
        // assert database has expected row
        $this->assertDatabaseHas('friends', ['user_id' => $user1->id, 'friend_user_id' => $user2->id, 'accepted' => 1]);

        // User1 unfriends user2
        $response = $this->actingAs($user1)->post('/api/user/unfriend', ['friend_user_id' => $user2->id]);
        $response->assertStatus(200);
        $this->assertDatabaseMissing('friends', ['user_id' => $user1->id, 'friend_user_id' => $user2->id]);

        // User1 sends user2 a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);

        // Other user accepts friend request
        $this->actingAs($user2)->post('/api/user/approve_friend_request', ['friend_user_id' => $user1->id]);

        // now friend request is accepted, user1 sends friend request when already friends - check no errors
        $response = $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);
        $response->assertStatus(200);
        // check no new rows are in the database
        $this->assertSame(1,
            Friend::where('user_min', $user1->id)->where('user_max', $user2->id)->where('accepted', 1)->count()
        );

        // user1 cancels a friend request that doesn't exist - check no errors
        $response = $this->actingAs($user1)->post('/api/user/cancel_friend_request', ['friend_user_id' => $user2->id]);
        $response->assertStatus(200);
        // check no new rows are in the database
        $this->assertSame(1,
            Friend::where('user_min', $user1->id)->where('user_max', $user2->id)->where('accepted', 1)->count()
        );

        // user1 accepts non-existent friend request
        $response = $this->actingAs($user1)->post('/api/user/approve_friend_request', ['friend_user_id' => $user2->id]);
        $response->assertStatus(200);
        // check no new rows are in the database
        $this->assertSame(1,
            Friend::where('user_min', $user1->id)->where('user_max', $user2->id)->where('accepted', 1)->count()
        );

        // User2 unfriends user1
        $response = $this->actingAs($user2)->post('/api/user/unfriend', ['friend_user_id' => $user1->id]);
        $response->assertStatus(200);
        $this->assertDatabaseMissing('friends', ['user_id' => $user1->id, 'friend_user_id' => $user2->id]);

        // user1 cancels a friend request that doesn't exist, now they are not friends - check no errors
        $response = $this->actingAs($user1)->post('/api/user/cancel_friend_request', ['friend_user_id' => $user2->id]);
        $response->assertStatus(200);
        // check no new rows are in the database
        $this->assertSame(0,
            Friend::where('user_min', $user1->id)->where('user_max', $user2->id)->where('accepted', 1)->count()
        );

        // user1 accepts non-existent friend request now that they are not friends - check no errors
        $response = $this->actingAs($user1)->post('/api/user/approve_friend_request', ['friend_user_id' => $user2->id]);
        $response->assertStatus(200);
        // check no new rows are in the database
        $this->assertSame(0,
            Friend::where('user_min', $user1->id)->where('user_max', $user2->id)->where('accepted', 1)->count()
        );

    }

    public function test_user_cannot_send_friend_request_to_themselves()
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        // User sends friend request to themselves
        $response = $this->actingAs($user)->post('/api/user/send_friend_request', [
            'friend_user_id' => $user->id
        ]);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('friends', ['user_id' => $user->id, 'friend_user_id' => $user->id]);
    }
}