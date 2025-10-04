<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class FriendsTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_send_and_cancel_friend_request(): void
    {
        $user1 = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user2 = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // Send a friend requests
        $response = $this->actingAs($user1)->post('/api/user/send_friend_request', [
            'friend_user_id' => $user2->id
        ]);

        $response->assertStatus(200);

        // assert database has expected row
        $this->assertDatabaseHas('friends', [
            'user_id'        => $user1->id,
            'friend_user_id' => $user2->id,
            'accepted'       => 0,
        ]);

        // Cancel friend request
        $response = $this->actingAs($user1)->post('/api/user/cancel_friend_request', [
            'friend_user_id' => $user2->id
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('friends', [
            'user_id'        => $user1->id,
            'friend_user_id' => $user2->id,
            'accepted'       => 1,
        ]);
    }

    public function test_users_can_accept_friend_requests_and_unfriend()
    {

        $user1 = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user2 = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // Send a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', [
            'friend_user_id' => $user2->id
        ]);

        // Other user accepts friend request
        $response = $this->actingAs($user2)->post('/api/user/approve_friend_request', [
            'friend_user_id' => $user1->id
        ]);

        $response->assertStatus(200);

        // assert database has expected row
        $this->assertDatabaseHas('friends', [
            'user_id'        => $user1->id,
            'friend_user_id' => $user2->id,
            'accepted'       => 1,
        ]);

        // User1 unfriends user2
        $response = $this->actingAs($user1)->post('/api/user/unfriend', [
            'friend_user_id' => $user2->id
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('friends', [
            'user_id'        => $user1->id,
            'friend_user_id' => $user2->id,
            'accepted'       => 1,
        ]);


        // Send a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', [
            'friend_user_id' => $user2->id
        ]);

        // Other user accepts friend request
        $this->actingAs($user2)->post('/api/user/approve_friend_request', [
            'friend_user_id' => $user1->id
        ]);

        // User2 unfriends user1
        $response = $this->actingAs($user2)->post('/api/user/unfriend', [
            'friend_user_id' => $user1->id
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('friends', [
            'user_id'        => $user1->id,
            'friend_user_id' => $user2->id,
            'accepted'       => 1,
        ]);
    }

    public function test_user_cannot_send_friend_request_to_themselves()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // User sends friend request to themselves
        $response = $this->actingAs($user)->post('/api/user/send_friend_request', [
            'friend_user_id' => $user->id
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('friends', [
            'user_id'        => $user->id,
            'friend_user_id' => $user->id,
            'accepted'       => 0,
        ]);
    }
}