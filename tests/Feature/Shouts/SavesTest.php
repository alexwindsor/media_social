<?php

namespace Tests\Feature\Relationships;

use App\Models\Friend;
use App\Models\Save;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use App\Models\User;
use App\Models\Shout;

class SavesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_save_and_unsave_a_shout(): void
    {
        Artisan::call('migrate:fresh');

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 creates a public shout
        $shout1 = Shout::factory()->create([
            'user_id' => $user1->id,
            'private' => false
        ]);
        // User2 creates a public shout
        $shout2 = Shout::factory()->create([
            'user_id' => $user2->id,
            'private' => false
        ]);

        // CHECK THAT USER2 CAN SAVE THE SHOUT
        $response = $this->actingAs($user2)->post('/api/shout/save', [
            'shout_id' => $shout1->id
        ]);
        $response->assertStatus(200);
        // assert save is created
        $this->assertDatabaseHas('saves', [
            'user_id' => $user2->id,
            'shout_id' => $shout1->id
        ]);
        // check that the number of saves stored in the shouts.saves_count has been incremented
        $this->assertDatabaseHas('shouts', [
            'id' => $shout1->id,
            'saves_count' => 1
        ]);

        // CHECK THAT USER2 CANNOT SAVE THE SAME POST AGAIN
        $response = $this->actingAs($user2)->post('/api/shout/save', [
            'shout_id' => $shout1->id
        ]);
        // check that it does not create an error
        $response->assertStatus(200);
        // check that no new save row was created
        $this->assertSame(1,
            Save::where('user_id', $user2->id)
                ->where('shout_id', $shout1->id)
                ->count()
        );
        // check that the number of saves stored in the shouts.saves_count has NOT been incremented
        $this->assertDatabaseHas('shouts', [
            'id' => $shout1->id,
            'saves_count' => 1
        ]);

        // CHECK THAT USER2 CAN UNSAVE THE SHOUT
        $response = $this->actingAs($user2)->post('/api/shout/unsave', [
            'shout_id' => $shout1->id
        ]);
        $response->assertStatus(200);
        // assert save row is not there anymore
        $this->assertDatabaseMissing('saves', [
            'user_id' => $user2->id,
            'shout_id' => $shout1->id
        ]);
        // check that the number of saves stored in the shouts.saves_count has been decremented
        $this->assertDatabaseHas('shouts', [
            'id' => $shout1->id,
            'saves_count' => 0
        ]);

        // CHECK THAT USER2 CAN NOT SAVE THEIR OWN SHOUT
        $response = $this->actingAs($user2)->post('/api/shout/save', [
            'shout_id' => $shout2->id
        ]);
        $response->assertStatus(200);

        // assert that no save row was created
        $this->assertDatabaseMissing('saves', [
            'user_id' => $user2->id,
            'shout_id' => $shout2->id
        ]);
        // check that the number of saves stored in the shouts.saves_count has not been incremented
        $this->assertDatabaseHas('shouts', [
            'id' => $shout2->id,
            'saves_count' => 0
        ]);

        // CHECK NO ERRORS IF USER2 UNSAVES A POST THAT THEY HAVEN'T SAVED
        $response = $this->actingAs($user2)->post('/api/shout/unsave', [
            'shout_id' => $shout1->id
        ]);
        $response->assertStatus(200);
        // check that the number of saves stored in the shouts.saves_count has not been decremented
        $this->assertDatabaseHas('shouts', [
            'id' => $shout2->id,
            'saves_count' => 0
        ]);
    }


    public function test_user_cannot_save_a_shout_from_blocked_user(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 creates a public shout
        $shout1 = Shout::factory()->create([
            'user_id' => $user1->id,
            'private' => false
        ]);
        // User2 creates a public shout
        $shout2 = Shout::factory()->create([
            'user_id' => $user2->id,
            'private' => false
        ]);

        // User1 blocks user2
        $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);

        // check that user1 cannot save user2's post
        $response = $this->actingAs($user1)->post('/api/shout/save', [
            'shout_id' => $shout2->id
        ]);
        $response->assertStatus(403);
        // assert save is created
        $this->assertDatabaseMissing('saves', [
            'user_id' => $user1->id,
            'shout_id' => $shout2->id
        ]);
        // check that the number of saves stored in the shouts.saves_count has not been incremented
        $this->assertDatabaseHas('shouts', [
            'id' => $shout1->id,
            'saves_count' => 0
        ]);

        // check that user2 cannot save user1's post
        $response = $this->actingAs($user2)->post('/api/shout/save', [
            'shout_id' => $shout1->id
        ]);
        $response->assertStatus(403);
        // assert save is not created
        $this->assertDatabaseMissing('saves', [
            'user_id' => $user2->id,
            'shout_id' => $shout1->id
        ]);
        // check that the number of saves stored in the shouts.saves_count has not been incremented
        $this->assertDatabaseHas('shouts', [
            'id' => $shout1->id,
            'saves_count' => 0
        ]);

    }


    public function test_user_cannot_save_a_private_shout_from_non_friend(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 creates a public shout
        $shout1 = Shout::factory()->create([
            'user_id' => $user1->id,
            'private' => true
        ]);

        // check that user2 cannot save user1's private post
        $response = $this->actingAs($user2)->post('/api/shout/save', [
            'shout_id' => $shout1->id
        ]);
        $response->assertStatus(403);
        // assert save is not created
        $this->assertDatabaseMissing('saves', [
            'user_id' => $user2->id,
            'shout_id' => $shout1->id
        ]);
        // check that the number of saves stored in the shouts.saves_count has not been incremented
        $this->assertDatabaseHas('shouts', [
            'id' => $shout1->id,
            'saves_count' => 0
        ]);

    }


    public function test_blocking_user_removes_all_saves_between_both_users(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 creates a public shout
        $shout1 = Shout::factory()->create([
            'user_id' => $user1->id,
            'private' => false
        ]);
        // User2 creates a public shout
        $shout2 = Shout::factory()->create([
            'user_id' => $user2->id,
            'private' => false
        ]);


        // user2 saves user1's shout
        $this->actingAs($user2)->post('/api/shout/save', [
            'shout_id' => $shout1->id
        ]);
        // user1 saves user2's shout
        $this->actingAs($user1)->post('/api/shout/save', [
            'shout_id' => $shout2->id
        ]);

        // user1 then blocks user2
        $this->actingAs($user1)->post('/api/user/block', ['blocked_user_id' => $user2->id]);

        // check that both saves are no longer there
        $this->assertDatabaseMissing('saves', [
            'user_id' => $user1->id,
            'shout_id' => $shout2->id
        ]);
        $this->assertDatabaseMissing('saves', [
            'user_id' => $user2->id,
            'shout_id' => $shout1->id
        ]);

        // check that the saves_count in both shouts rows have been decremented
        $this->assertDatabaseHas('shouts', [
            'id' => $shout1->id,
            'saves_count' => 0
        ]);
        $this->assertDatabaseHas('shouts', [
            'id' => $shout2->id,
            'saves_count' => 0
        ]);

    }




    public function test_unfriending_user_removes_only_private_saves_between_both_users(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // User1 creates a public shout
        $shout1 = Shout::factory()->create([
            'user_id' => $user1->id,
            'private' => false
        ]);
        // User1 creates a private shout
        $shout2 = Shout::factory()->create([
            'user_id' => $user1->id,
            'private' => true
        ]);
        // User2 creates a public shout
        $shout3 = Shout::factory()->create([
            'user_id' => $user2->id,
            'private' => false
        ]);
        // User2 creates a private shout
        $shout4 = Shout::factory()->create([
            'user_id' => $user2->id,
            'private' => true
        ]);

        // user1 and user2 become friends
        Friend::factory()->create([
            'user_id' => $user1->id,
            'friend_user_id' => $user2->id,
            'accepted' => true
        ]);

        // user1 saves user2's shouts
        $this->actingAs($user1)->post('/api/shout/save', ['shout_id' => $shout3->id]);
        $this->actingAs($user1)->post('/api/shout/save', ['shout_id' => $shout4->id]);
        // user2 saves user1's shouts
        $this->actingAs($user2)->post('/api/shout/save', ['shout_id' => $shout1->id]);
        $this->actingAs($user2)->post('/api/shout/save', ['shout_id' => $shout2->id]);

        // user1 unfriends user2
        $this->actingAs($user1)->post('/api/user/unfriend', ['friend_user_id' => $user2->id]);

        // check that the public posts by each user are still saved by the other user
        $this->assertDatabaseHas('saves', [
            'user_id' => $user1->id,
            'shout_id' => $shout3->id
        ]);
        $this->assertDatabaseHas('saves', [
            'user_id' => $user2->id,
            'shout_id' => $shout1->id
        ]);
        // check that the private posts by each user are no longer saved
        $this->assertDatabaseMissing('saves', [
            'user_id' => $user1->id,
            'shout_id' => $shout4->id
        ]);
        $this->assertDatabaseMissing('saves', [
            'user_id' => $user2->id,
            'shout_id' => $shout2->id
        ]);

        // check each post has the correct saves_count
        $this->assertDatabaseHas('shouts', [
            'id' => $shout1->id,
            'user_id' => $user1->id,
            'saves_count' => 1
        ]);
        $this->assertDatabaseHas('shouts', [
            'id' => $shout2->id,
            'user_id' => $user1->id,
            'saves_count' => 0
        ]);
        $this->assertDatabaseHas('shouts', [
            'id' => $shout3->id,
            'user_id' => $user2->id,
            'saves_count' => 1
        ]);
        $this->assertDatabaseHas('shouts', [
            'id' => $shout4->id,
            'user_id' => $user2->id,
            'saves_count' => 0
        ]);

    }



}
