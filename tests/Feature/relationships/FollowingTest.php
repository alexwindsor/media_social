<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class FollowingTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_can_follow_eachother(): void
    {
        $user1 = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user2 = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // User1 follows user2
        $response = $this->actingAs($user1)->post('/api/user/follow', [
            'following_user_id' => $user2->id
        ]);

        $response->assertStatus(200);

        // assert database has expected row
        $this->assertDatabaseHas('follows', [
            'user_id'        => $user1->id,
            'following_user_id' => $user2->id
        ]);

        // User2 follows user1
        $response = $this->actingAs($user2)->post('/api/user/follow', [
            'following_user_id' => $user1->id
        ]);

        $response->assertStatus(200);

        // assert database has expected row
        $this->assertDatabaseHas('follows', [
            'user_id'        => $user2->id,
            'following_user_id' => $user1->id
        ]);


        // User2 unfollows user1
        $response = $this->actingAs($user2)->post('/api/user/unfollow', [
            'following_user_id' => $user1->id
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('follows', [
            'user_id'        => $user2->id,
            'following_user_id' => $user1->id
        ]);
    }


    public function test_following_user_unfriends_them()
    {
        $user1 = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user2 = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // User1 follows user2
        $this->actingAs($user1)->post('/api/user/follow', [
            'following_user_id' => $user2->id
        ]);

        // User1 sends user2 a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', [
            'friend_user_id' => $user2->id
        ]);

        // assert that user1 is still following user2
        $this->assertDatabaseHas('follows', [
            'user_id'        => $user1->id,
            'following_user_id' => $user2->id
        ]);

        // Other user accepts friend request
        $this->actingAs($user2)->post('/api/user/approve_friend_request', [
            'friend_user_id' => $user1->id
        ]);

        // assert that user1 is not now following user2
        $this->assertDatabaseMissing('follows', [
            'user_id'        => $user1->id,
            'following_user_id' => $user2->id
        ]);



    }

    public function test_user_cannot_follow_themselves()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // User sends friend request to themselves
        $response = $this->actingAs($user)->post('/api/user/follow', [
            'following_user_id' => $user->id
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('follows', [
            'user_id'        => $user->id,
            'following_user_id' => $user->id
        ]);
    }



}