<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class BlockTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_block_and_unblock_another_user(): void
    {
        $user1 = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user2 = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // User1 blocks user2
        $response = $this->actingAs($user1)->post('/api/user/block', [
            'blocked_user_id' => $user2->id
        ]);

        $response->assertStatus(200);

        // assert database has expected row
        $this->assertDatabaseHas('blocks', [
            'user_id'        => $user1->id,
            'blocked_user_id' => $user2->id
        ]);

        // User1 unblocks user2
        $response = $this->actingAs($user1)->post('/api/user/unblock', [
            'blocked_user_id' => $user2->id
        ]);

        $response->assertStatus(200);

        // assert block row removed
        $this->assertDatabaseMissing('blocks', [
            'user_id'        => $user1->id,
            'blocked_user_id' => $user2->id
        ]);

    }

    public function test_user_cannot_block_someone_who_has_blocked_them()
    {
        $user1 = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user2 = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // User1 blocks user2
        $this->actingAs($user1)->post('/api/user/block', [
            'blocked_user_id' => $user2->id
        ]);

        // User2 tries to block user1
        $response = $this->actingAs($user2)->post('/api/user/block', [
            'blocked_user_id' => $user1->id
        ]);

        $response->assertStatus(200);

        // assert block row removed
        $this->assertDatabaseMissing('blocks', [
            'user_id'        => $user2->id,
            'blocked_user_id' => $user1->id
        ]);

    }

    public function test_blocking_user_removes_friends_row()
    {
        $user1 = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user2 = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // User1 sends user2 a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', [
            'friend_user_id' => $user2->id
        ]);

        // User1 then blocks user2
        $response = $this->actingAs($user1)->post('/api/user/block', [
            'blocked_user_id' => $user2->id
        ]);

        $response->assertStatus(200);

        // assert database has expected row
        $this->assertDatabaseHas('blocks', [
            'user_id'        => $user1->id,
            'blocked_user_id' => $user2->id
        ]);

        // assert friend row is gone
        $this->assertDatabaseMissing('friends', [
            'user_id'        => $user1->id,
            'friend_user_id' => $user2->id
        ]);

        // same test again but with the recipient of the friend request blocking the sender
        $user1 = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user2 = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // User1 sends user2 a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', [
            'friend_user_id' => $user2->id
        ]);

        // User2 then blocks user1
        $response = $this->actingAs($user2)->post('/api/user/block', [
            'blocked_user_id' => $user1->id
        ]);

        $response->assertStatus(200);

        // assert database has expected row
        $this->assertDatabaseHas('blocks', [
            'user_id'        => $user2->id,
            'blocked_user_id' => $user1->id
        ]);

        // assert friend row is gone
        $this->assertDatabaseMissing('friends', [
            'user_id'        => $user1->id,
            'friend_user_id' => $user2->id
        ]);
    }


    public function test_blocking_user_removes_following_rows()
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

        // User2 follows user1
        $this->actingAs($user2)->post('/api/user/follow', [
            'following_user_id' => $user1->id
        ]);


        // User1 then blocks user2
        $response = $this->actingAs($user1)->post('/api/user/block', [
            'blocked_user_id' => $user2->id
        ]);

        $response->assertStatus(200);

        // assert database has expected row
        $this->assertDatabaseHas('blocks', [
            'user_id'        => $user1->id,
            'blocked_user_id' => $user2->id
        ]);

        // assert following rows are is gone
        $this->assertDatabaseMissing('follows', [
            'user_id'        => $user1->id,
            'following_user_id' => $user2->id
        ]);
        $this->assertDatabaseMissing('follows', [
            'user_id'        => $user2->id,
            'following_user_id' => $user1->id
        ]);

    }

    public function test_user_cannot_accept_friend_request_when_blocked()
    {
        $user1 = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user2 = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // User1 sends user2 a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', [
            'friend_user_id' => $user2->id
        ]);

        // User1 then blocks user2
        $this->actingAs($user1)->post('/api/user/block', [
            'blocked_user_id' => $user2->id
        ]);


        // Other user tries to accept friend request that should now be deleted
        $response = $this->actingAs($user2)->post('/api/user/approve_friend_request', [
            'friend_user_id' => $user1->id
        ]);

        $response->assertStatus(200);

        // assert friends row is gone
        $this->assertDatabaseMissing('friends', [
            'user_id'        => $user1->id,
            'friend_user_id' => $user2->id
        ]);


    }


    public function test_user_cannot_follow_or_friend_if_blocked()
    {
        $user1 = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user2 = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // User1 blocks user2
        $this->actingAs($user1)->post('/api/user/block', [
            'blocked_user_id' => $user2->id
        ]);

        // User2 tries to send user1 a friend requests
        $response = $this->actingAs($user2)->post('/api/user/send_friend_request', [
            'friend_user_id' => $user1->id
        ]);

        $response->assertStatus(200);

        // assert no friends row was created
        $this->assertDatabaseMissing('friends', [
            'user_id'        => $user2->id,
            'friend_user_id' => $user1->id
        ]);

        // User2 tries to follow user1
        $response = $this->actingAs($user2)->post('/api/user/follow', [
            'following_user_id' => $user1->id
        ]);

        $response->assertStatus(200);

        // assert no following row was created
        $this->assertDatabaseMissing('follows', [
            'user_id'        => $user2->id,
            'following_user_id' => $user1->id
        ]);
    }




    public function test_user_cannot_block_themselves()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // User sends friend request to themselves
        $response = $this->actingAs($user)->post('/api/user/block', [
            'blocked_user_id' => $user->id
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('blocks', [
            'user_id'        => $user->id,
            'blocked_user_id' => $user->id
        ]);
    }



}