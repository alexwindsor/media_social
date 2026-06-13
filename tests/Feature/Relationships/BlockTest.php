<?php

namespace Tests\Feature\Relationships;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class BlockTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_block_and_unblock_another_user(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 blocks user2
        $response = $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);
        $response->assertStatus(200);
        
        // assert database has expected row
        $this->assertDatabaseHas('blocks', [
            'user_id'        => $user1->id,
            'blocked_user_id' => $user2->id
        ]);

        // User1 unblocks user2
        $response = $this->actingAs($user1)->post('/api/user/unblock', ['blocked_user_id' => $user2->id]);
        $response->assertStatus(200);
        
        // assert block row removed
        $this->assertDatabaseMissing('blocks', [
            'user_id'        => $user1->id,
            'blocked_user_id' => $user2->id
        ]);
    }

    public function test_user_cannot_unblock_a_user_who_has_blocked_them(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 blocks user2
        $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);

        // User2 tries to unblock user1
        $this->actingAs($user2)->post('/api/user/unblock', ['blocked_user_id' => $user2->id]);

        // assert database still has block row
        $this->assertDatabaseHas('blocks', [
            'user_id'        => $user1->id,
            'blocked_user_id' => $user2->id
        ]);

    }

    public function test_user_cannot_block_someone_who_has_blocked_them()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 blocks user2
        $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);

        // User2 tries to block user1
        $response = $this->actingAs($user2)->post('/api/user/block', ['blocked_user_id' => $user1->id]);
        $response->assertStatus(403);

        // assert block row removed
        $this->assertDatabaseMissing('blocks', [
            'user_id' => $user2->id,
            'blocked_user_id' => $user1->id
        ]);

    }

    public function test_user_cannot_block_themselves()
    {
        $user = User::factory()->create();

        // User blocks themselves
        $response = $this->actingAs($user)->post('/api/user/block', ['blocked_user_id' => $user->id]);
        $response->assertStatus(403);

        $this->assertDatabaseMissing('blocks', [
            'user_id'        => $user->id,
            'blocked_user_id' => $user->id
        ]);
    }

    public function test_blocking_user_removes_friends_row()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 sends user2 a friend request
        $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);

        // User1 then blocks user2
        $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);

        // assert friend row is gone
        $this->assertDatabaseMissing('friends', ['user_id' => $user1->id, 'friend_user_id' => $user2->id]);

        // same test again but with the recipient of the friend request blocking the sender
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 sends user2 a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);

        // User2 then blocks user1
        $this->actingAs($user2)->post('/api/user/block', ['blocked_user_id' => $user1->id]);

        // assert friend row is gone
        $this->assertDatabaseMissing('friends', ['user_id' => $user1->id, 'friend_user_id' => $user2->id]);
    }


    public function test_blocking_user_removes_following_rows()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 follows user2
        $this->actingAs($user1)->post('/api/user/follow', ['following_user_id' => $user2->id]);

        // User2 follows user1
        $this->actingAs($user2)->post('/api/user/follow', ['following_user_id' => $user1->id]);

        // User1 then blocks user2
        $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);

        // assert following rows are is gone
        $this->assertDatabaseMissing('follows', ['user_id' => $user1->id, 'following_user_id' => $user2->id]);
        $this->assertDatabaseMissing('follows', ['user_id' => $user2->id, 'following_user_id' => $user1->id]);
    }

    public function test_user_cannot_accept_friend_request_when_blocked()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 sends user2 a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);

        // User1 then blocks user2
        $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);

        // assert friends row is gone
        $this->assertDatabaseMissing('friends', ['user_id' => $user1->id, 'friend_user_id' => $user2->id]);

        // Other user tries to accept friend request that should now be deleted
        $response = $this->actingAs($user2)->post('/api/user/approve_friend_request', ['friend_user_id' => $user1->id]);
        $response->assertStatus(403);
    }


    public function test_user_cannot_do_any_actions_to_another_user_if_blocked()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 sends user2 a friend requests
        $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);

        // User1 blocks user2
        $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);

        // assert friends row is gone
        $this->assertDatabaseMissing('friends', ['user_id' => $user1->id, 'friend_user_id' => $user2->id]);

        // user2 tries to send user1 a friend requests
        $response = $this->actingAs($user2)->post('/api/user/send_friend_request', ['friend_user_id' => $user1->id]);
        $response->assertStatus(403);

        // user1 tries to send user2 a friend requests
        $response = $this->actingAs($user1)->post('/api/user/send_friend_request', ['friend_user_id' => $user2->id]);
        $response->assertStatus(403);

        // assert no friends row was created
        $this->assertDatabaseMissing('friends', ['user_id' => $user2->id, 'friend_user_id' => $user1->id]);

        // user2 tries to follow user1
        $response = $this->actingAs($user2)->post('/api/user/follow', ['following_user_id' => $user1->id]);
        $response->assertStatus(403);
        // assert no following row was created
        $this->assertDatabaseMissing('follows', ['user_id' => $user2->id,  'following_user_id' => $user1->id]);

        // user1 tries to follow user2
        $response = $this->actingAs($user1)->post('/api/user/follow', ['following_user_id' => $user2->id]);
        $response->assertStatus(403);
        // assert no following row was created
        $this->assertDatabaseMissing('follows', ['user_id' => $user1->id,  'following_user_id' => $user2->id]);

        // user2 tries to approve non-existent friend request from user1
        $response = $this->actingAs($user2)->post('/api/user/approve_friend_request', ['friend_user_id' => $user1->id]);
        $response->assertStatus(403);
        // assert no friend row was created
        $this->assertDatabaseMissing('friends', ['user_id' => $user1->id,  'friend_user_id' => $user2->id]);

        // user2 tries to unfriend user1
        $response = $this->actingAs($user2)->post('/api/user/unfriend', ['friend_user_id' => $user1->id]);
        $response->assertStatus(403);

        // user2 tries to cancel friend request from user1 (after they were blocked)
        $response = $this->actingAs($user2)->post('/api/user/cancel_friend_request', ['friend_user_id' => $user1->id]);
        $response->assertStatus(403);

        // user2 tries to unfriend user1 (after they were blocked)
        $response = $this->actingAs($user2)->post('/api/user/unfriend', ['friend_user_id' => $user1->id]);
        $response->assertStatus(403);

        // user2 tries to unfollow user1
        $response = $this->actingAs($user2)->post('/api/user/unfollow', ['following_user_id' => $user1->id]);
        $response->assertStatus(403);
    }

    public function test_404_response_to_blocked_user_pages()
    {

        $user1 = User::factory()->create(['username' => 'user1']);
        $user2 = User::factory()->create(['username' => 'user2']);

        // User1 blocks user2
        $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);

        $response = $this->actingAs($user1)->get('/user/user2');
        $response->assertStatus(404);
        $response = $this->actingAs($user1)->get('/user/user2/shouts');
        $response->assertStatus(404);
        $response = $this->actingAs($user1)->get('/user/user2/saved/shouts');
        $response->assertStatus(404);


        $response = $this->actingAs($user2)->get('/user/user1');
        $response->assertStatus(404);
        $response = $this->actingAs($user2)->get('/user/user1/shouts');
        $response->assertStatus(404);
        $response = $this->actingAs($user2)->get('/user/user1/saved/shouts');
        $response->assertStatus(404);
    }


}
