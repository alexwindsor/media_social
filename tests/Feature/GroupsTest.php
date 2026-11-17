<?php

namespace Tests\Feature\Shouts;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Friend;
use App\Models\Group;
use App\Models\GroupAdmin;
use App\Models\GroupInvite;
use App\Models\GroupUser;
use App\Models\Save;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use App\Models\User;
use App\Models\Shout;

class GroupsTest extends TestCase
{
    use RefreshDatabase;



    public function test_users_can_create_a_group(): void
    {
        Artisan::call('migrate:fresh');

        $user = User::factory()->create();

        // $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson('/api/groups/add/', [
            'new_group' => [
                'name' => 'New Test Group',
                'description' => 'This is a test group...',
                'private' => 1,
            ]
        ]);

        $response->assertStatus(200);
        $response->assertContent((string) $response->json());

        $this->assertDatabaseHas('groups', [
            'name' => 'New Test Group',
            'description' => 'This is a test group...',
            'private' => 1
        ]);

        // test that you can't create a group with invalid characters
        $response = $this->actingAs($user)->postJson('/api/groups/add/', [
            'new_group' => [
                'name' => 'Invalid characters : !"£$%^?/',
                'description' => 'This is a test group...',
                'private' => 1,
            ]
        ]);

        $response->assertStatus(422);

    }

    public function test_users_can_delete_their_own_groups() :void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();
        $user4 = User::factory()->create();

        $group = Group::factory()->create(['owner_id' => $user1->id]);

        // test that user2 cannot delete user1's group
        $response = $this->actingAs($user2)->postJson('/api/groups/deleteGroup/', [
            'group_id' => $group->id
        ]);
        $response->assertStatus(403);

        // user2 and user3 join the group
        GroupUser::factory()->create(['group_id' => $group->id, 'user_id' => $user2->id]);
        GroupAdmin::factory()->create(['group_id' => $group->id, 'user_id' => $user2->id]);

        // user2 invites user4 to the group
        GroupInvite::factory()->create(['group_id' => $group->id, 'user_id' => $user2->id, 'invited_user_id' => $user4->id]);

        // user2 posts a shout to the group
        Shout::factory()->create(['group_id' => $group->id, 'user_id' => $user2->id]);

        // test that user1 can delete their own group
        $response = $this->actingAs($user1)->postJson('/api/groups/deleteGroup/', [
            'group_id' => $group->id
        ]);
        $response->assertStatus(200);

        // check that all the rows in groups, group_users, group_admins, group_invites and shouts have all been deleted
        $this->assertDatabaseMissing('groups', ['id' => $group->id]);
        $this->assertDatabaseMissing('group_users', ['group_id' => $group->id]);
        $this->assertDatabaseMissing('group_admins', ['group_id' => $group->id]);
        $this->assertDatabaseMissing('group_invites', ['group_id' => $group->id]);
        $this->assertDatabaseMissing('shouts', ['group_id' => $group->id]);

    }

    public function test_removing_user_from_private_group_also_deletes_their_shouts(): void
    {
        // create two users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // user1 makes a private and a public group
        $group_private = Group::factory()->create(['owner_id' => $user1->id, 'private' => 1]);
        $group_public = Group::factory()->create(['owner_id' => $user1->id, 'private' => 0]);

        // user2 joins both groups
        GroupUser::factory()->create(['group_id' => $group_private->id, 'user_id' => $user2->id]);
        GroupUser::factory()->create(['group_id' => $group_public->id, 'user_id' => $user2->id]);

        // user2 makes a post in each group
        $shout1 = Shout::factory()->create(['group_id' => $group_private->id, 'user_id' => $user2->id]);
        $shout2 = Shout::factory()->create(['group_id' => $group_public->id, 'user_id' => $user2->id]);

        // user1 removes user2 from the private group
        $response = $this->actingAs($user1)->post('/api/groups/removeMember/', [
            'group_id' => $group_private->id,
            'group_role' => 'owner',
            'user_id' => $user2->id,
            'user_role' => 'subscriber'
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseMissing('shouts', ['id' => $shout1->id]);

        // user1 removes user2 from the public group
        $response = $this->actingAs($user1)->post('/api/groups/removeMember/', [
            'group_id' => $group_public->id,
            'group_role' => 'owner',
            'user_id' => $user2->id,
            'user_role' => 'subscriber'
        ]);

        $response->assertStatus(200);

        // the shout should still be there because this is a public group
        $this->assertDatabaseHas('shouts', ['id' => $shout2->id]);

    }

    public function test_users_can_join_and_leave_public_groups(): void
    {
        // create two users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // user1 makes a private and a public group
        $group_private = Group::factory()->create(['owner_id' => $user1->id, 'private' => 1]);
        $group_public = Group::factory()->create(['owner_id' => $user1->id, 'private' => 0]);

        // user2 tries to join the private group
        $response = $this->actingAs($user2)->get('/api/groups/joinPublicGroup/' . $group_private->id);
        $response->assertStatus(403);
        $this->assertDatabaseMissing('group_users', [
            'user_id' => $user2->id,
            'group_id' => $group_public->id
        ]);

        // user2 joins the public group
        $response = $this->actingAs($user2)->get('/api/groups/joinPublicGroup/' . $group_public->id);
        $response->assertStatus(200);
        $this->assertDatabaseHas('group_users', [
            'user_id' => $user2->id,
            'group_id' => $group_public->id
        ]);

        // user2 tries to leave the public group, wrongly saying that they are an admin
        $response = $this->actingAs($user2)->post('/api/groups/leave/' . $group_public->id, [
            'role' => 'admin'
        ]);
        $response->assertStatus(403);
        $this->assertDatabaseHas('group_users', [
            'user_id' => $user2->id,
            'group_id' => $group_public->id
        ]);

        // user2 leaves the public group
        $response = $this->actingAs($user2)->post('/api/groups/leave/' . $group_public->id, [
            'role' => 'subscriber'
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseMissing('group_users', [
            'user_id' => $user2->id,
            'group_id' => $group_public->id
        ]);

    }


    public function test_leaving_private_group_also_deletes_your_shouts(): void
    {

        // create two users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // user1 makes a private and a public group
        $group_private = Group::factory()->create(['owner_id' => $user1->id, 'private' => 1]);
        $group_public = Group::factory()->create(['owner_id' => $user1->id, 'private' => 0]);

        // user2 joins both groups
        GroupUser::factory()->create(['group_id' => $group_private->id, 'user_id' => $user2->id]);
        GroupUser::factory()->create(['group_id' => $group_public->id, 'user_id' => $user2->id]);

        // user2 makes a post in each group
        $shout1 = Shout::factory()->create(['group_id' => $group_private->id, 'user_id' => $user2->id]);
        $shout2 = Shout::factory()->create(['group_id' => $group_public->id, 'user_id' => $user2->id]);

        // user2 leaves the private group
        $response = $this->actingAs($user2)->post('/api/groups/leave/' . $group_private->id, [
            'role' => 'subscriber'
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseMissing('shouts', ['id' => $shout1->id]);

        // user2 leaves the public group
        $response = $this->actingAs($user2)->post('/api/groups/leave/' . $group_public->id, [
            'role' => 'subscriber'
        ]);
        $response->assertStatus(200);
        // the shout should still be there because this is a public group
        $this->assertDatabaseHas('shouts', ['id' => $shout2->id]);

    }


    public function test_blocked_users_are_removed_from_eachothers_groups_and_shouts_deleted(): void
    {

        // when a user blocks another user
        // each user is removed from any group that the other user owns
        // all shouts by each user are deleted from any private group that the other user owns
        // all group invites made from one user to the other are deleted

        // create two users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // both users make two groups each, one public, one private,
        $group1_private = Group::factory()->create(['owner_id' => $user1->id, 'private' => 1]);
        $group1_public = Group::factory()->create(['owner_id' => $user1->id, 'private' => 0]);
        $group2_private = Group::factory()->create(['owner_id' => $user2->id, 'private' => 1]);
        $group2_public = Group::factory()->create(['owner_id' => $user2->id, 'private' => 0]);

        // each user subscribes to each other's groups, as users or admins
        GroupUser::factory()->create(['group_id' => $group1_private->id, 'user_id' => $user2->id]);
        GroupAdmin::factory()->create(['group_id' => $group1_public->id, 'user_id' => $user2->id]);
        GroupUser::factory()->create(['group_id' => $group2_private->id, 'user_id' => $user1->id]);
        GroupAdmin::factory()->create(['group_id' => $group2_public->id, 'user_id' => $user1->id]);

        // each user makes shouts for each of the groups that they are users / admins of
        Shout::factory()->create(['group_id' => $group1_private->id, 'user_id' => $user2->id]);
        Shout::factory()->create(['group_id' => $group1_public->id, 'user_id' => $user2->id]);
        Shout::factory()->create(['group_id' => $group2_private->id, 'user_id' => $user1->id]);
        Shout::factory()->create(['group_id' => $group2_public->id, 'user_id' => $user1->id]);

        // both users make a group each, to invite each other to
        $group3 = Group::factory()->create(['owner_id' => $user1->id]);
        $group4 = Group::factory()->create(['owner_id' => $user2->id]);

        // each user invites the other to their group
        GroupInvite::factory()->create(['group_id' => $group3->id, 'user_id' => $user1->id, 'invited_user_id' => $user2->id]);
        GroupInvite::factory()->create(['group_id' => $group4->id, 'user_id' => $user2->id, 'invited_user_id' => $user1->id]);

        // user1 blocks user2
        $this->actingAs($user1)->post('/api/user/block', [
            'blocked_user_id' => $user2->id,
        ]);

        // check that the users' shouts have been removed from each other's groups
        $this->assertDatabaseMissing('shouts', ['group_id' => $group1_private->id, 'user_id' => $user2->id]);
        $this->assertDatabaseMissing('shouts', ['group_id' => $group1_public->id, 'user_id' => $user2->id]);
        $this->assertDatabaseMissing('shouts', ['group_id' => $group2_private->id, 'user_id' => $user1->id]);
        $this->assertDatabaseMissing('shouts', ['group_id' => $group2_public->id, 'user_id' => $user1->id]);

        // check that the users have been removed from each other's private groups
        $this->assertDatabaseMissing('group_users', ['group_id' => $group1_private->id, 'user_id' => $user2->id]);
        $this->assertDatabaseMissing('group_admins', ['group_id' => $group1_public->id, 'user_id' => $user2->id]);
        $this->assertDatabaseMissing('group_users', ['group_id' => $group2_private->id, 'user_id' => $user1->id]);
        $this->assertDatabaseMissing('group_admins', ['group_id' => $group2_public->id, 'user_id' => $user1->id]);

        // check that any invites to groups by either user to the other are also deleted
        $this->assertDatabaseMissing('group_invites', [
            'group_id' => $group3->id, 'user_id' => $user1->id, 'invited_user_id' => $user2->id
        ]);
        $this->assertDatabaseMissing('group_invites', [
            'group_id' => $group4->id, 'user_id' => $user2->id, 'invited_user_id' => $user1->id
        ]);
    }

    public function test_only_owners_and_admins_can_delete_shouts_in_groups():void
    {
        // create four users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();
        $user4 = User::factory()->create();

        // user1 makes a group
        $group1 = Group::factory()->create(['owner_id' => $user1->id]);

        // user2 becomes an admin of the group
        GroupAdmin::factory()->create(['group_id' => $group1->id, 'user_id' => $user2->id]);

        // user3 becomes a subscriber
        GroupUser::factory()->create(['group_id' => $group1->id, 'user_id' => $user3->id]);

        // users 1, 2 and 3 post shouts to the group
        $shout1 = Shout::factory()->create(['group_id' => $group1->id, 'user_id' => $user1->id]);
        $shout2 = Shout::factory()->create(['group_id' => $group1->id, 'user_id' => $user2->id]);
        $shout3 = Shout::factory()->create(['group_id' => $group1->id, 'user_id' => $user3->id]);

        // check that user4 cannot delete a shout
        $response = $this->actingAs($user4)->delete('/api/shout', [
            'shout_id' => $shout1->id, 'group_id' => $group1->id, 'group_role' => null
        ]);
        $response->assertStatus(403);
        $response = $this->actingAs($user4)->delete('/api/shout', [
            'shout_id' => $shout1->id, 'group_id' => $group1->id, 'group_role' => 'owner'
        ]);
        $response->assertStatus(403);
        $response = $this->actingAs($user4)->delete('/api/shout', [
            'shout_id' => $shout1->id, 'group_id' => $group1->id, 'group_role' => 'admin'
        ]);
        $response->assertStatus(403);

        // $this->withoutExceptionHandling();

        // check that user3 cannot delete a shout by others
        $response = $this->actingAs($user3)->delete('/api/shout', [
            'shout_id' => $shout1->id, 'group_id' => $group1->id, 'group_role' => null
        ]);
        $response->assertStatus(403);
        $response = $this->actingAs($user3)->delete('/api/shout', [
            'shout_id' => $shout1->id, 'group_id' => $group1->id, 'group_role' => 'owner'
        ]);
        $response->assertStatus(403);
        $response = $this->actingAs($user3)->delete('/api/shout', [
            'shout_id' => $shout1->id, 'group_id' => $group1->id, 'group_role' => 'admin'
        ]);
        $response->assertStatus(403);
        $this->assertDatabaseHas('shouts', ['id' => $shout1->id]);

        // check that user3 can delete their own shout
        $response = $this->actingAs($user3)->delete('/api/shout', [
            'shout_id' => $shout3->id, 'group_id' => $group1->id, 'group_role' => 'subscriber'
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseMissing('shouts', ['id' => $shout3->id]);

        // recreate the deleted shout
        $shout3 = Shout::factory()->create(['group_id' => $group1->id, 'user_id' => $user3->id]);

        // check that user2 can delete all the shouts
        $response = $this->actingAs($user2)->delete('/api/shout', [
            'shout_id' => $shout1->id, 'group_id' => $group1->id, 'group_role' => 'admin'
        ]);
        $response->assertStatus(200);
        $response = $this->actingAs($user2)->delete('/api/shout', [
            'shout_id' => $shout2->id, 'group_id' => $group1->id, 'group_role' => 'admin'
        ]);
        $response->assertStatus(200);
        $response = $this->actingAs($user2)->delete('/api/shout', [
            'shout_id' => $shout3->id, 'group_id' => $group1->id, 'group_role' => 'admin'
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseMissing('shouts', ['group_id' => $group1->id]);


        // recreate the deleted shouts
        $shout1 = Shout::factory()->create(['group_id' => $group1->id, 'user_id' => $user1->id]);
        $shout2 = Shout::factory()->create(['group_id' => $group1->id, 'user_id' => $user2->id]);
        $shout3 = Shout::factory()->create(['group_id' => $group1->id, 'user_id' => $user3->id]);

        // check that user1 can delete all the shouts
        $response = $this->actingAs($user1)->delete('/api/shout', [
            'shout_id' => $shout1->id, 'group_id' => $group1->id, 'group_role' => 'owner'
        ]);
        $response->assertStatus(200);
        $response = $this->actingAs($user1)->delete('/api/shout', [
            'shout_id' => $shout2->id, 'group_id' => $group1->id, 'group_role' => 'owner'
        ]);
        $response->assertStatus(200);
        $response = $this->actingAs($user1)->delete('/api/shout', [
            'shout_id' => $shout3->id, 'group_id' => $group1->id, 'group_role' => 'owner'
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseMissing('shouts', ['group_id' => $group1->id]);
    }

    public function test_that_only_owners_and_admins_can_remove_users_from_groups(): void
    {
        // create three users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        // user1 makes a group
        $group1 = Group::factory()->create(['owner_id' => $user1->id]);

        // user2 becomes an admin of that group
        GroupAdmin::factory()->create(['group_id' => $group1->id, 'user_id' => $user2->id]);

        // user3 becomes a subscriber
        GroupUser::factory()->create(['group_id' => $group1->id, 'user_id' => $user3->id]);

        // user3 tries to remove user2 from the group
        $response = $this->actingAs($user3)->postJson('/api/groups/removeMember/', [
            'group_id' => $group1->id, 'group_role' => 'subscriber', 'user_id' => $user2->id, 'user_role' => 'admin'
        ]);
        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['group_role']);
        $this->assertDatabaseHas('group_admins', ['group_id' => $group1->id, 'user_id' => $user2->id]);


        // user3 tries to remove user2 from the group, falsely claiming to be an admin
        $response = $this->actingAs($user3)->postJson('/api/groups/removeMember/', [
            'group_id' => $group1->id, 'group_role' => 'admin', 'user_id' => $user2->id, 'user_role' => 'admin'
        ]);

        $this->assertDatabaseHas('group_admins', ['group_id' => $group1->id, 'user_id' => $user2->id]);
        $response->assertStatus(403);

        // user2 removes user3 from the group
        $response = $this->actingAs($user2)->postJson('/api/groups/removeMember/', [
            'group_id' => $group1->id, 'group_role' => 'admin', 'user_id' => $user3->id, 'user_role' => 'subscriber'
        ]);

        $this->assertDatabaseMissing('group_admins', ['group_id' => $group1->id, 'user_id' => $user3->id]);
        $response->assertStatus(200);

        // user3 becomes a subscriber again
        GroupUser::factory()->create(['group_id' => $group1->id, 'user_id' => $user3->id]);

        // user1 removes user3 from the group
        $response = $this->actingAs($user1)->postJson('/api/groups/removeMember/', [
            'group_id' => $group1->id, 'group_role' => 'owner', 'user_id' => $user3->id, 'user_role' => 'subscriber'
        ]);

        $this->assertDatabaseMissing('group_admins', ['group_id' => $group1->id, 'user_id' => $user3->id]);
        $response->assertStatus(200);

        // user1 removes user2 from the group
        $response = $this->actingAs($user1)->postJson('/api/groups/removeMember/', [
            'group_id' => $group1->id, 'group_role' => 'owner', 'user_id' => $user2->id, 'user_role' => 'admin'
        ]);

        $this->assertDatabaseMissing('group_admins', ['group_id' => $group1->id, 'user_id' => $user2->id]);
        $response->assertStatus(200);

        /*
            Here we test that admins can remove other admins from the group
            - might need to change it in the future so that only owners can remove admins and only owners and admins can remove subscribers
        */

        // user2 and user3 becomes admins of the group
        GroupAdmin::factory()->create(['group_id' => $group1->id, 'user_id' => $user2->id]);
        GroupAdmin::factory()->create(['group_id' => $group1->id, 'user_id' => $user3->id]);

        // user2 removes user3 from the group
        $response = $this->actingAs($user2)->postJson('/api/groups/removeMember/', [
            'group_id' => $group1->id, 'group_role' => 'admin', 'user_id' => $user3->id, 'user_role' => 'admin'
        ]);

        $this->assertDatabaseMissing('group_admins', ['group_id' => $group1->id, 'user_id' => $user3->id]);
        $response->assertStatus(200);

    }

    public function test_eligible_list_of_friends_to_invite(): void
    {
        // when clicking on 'invite friends', it should only return a list of friends who are :
        // - friends
        // - not the owner of the group
        // - not an admin of the group
        // - not a subscriber of the group
        // - hasn't already been invited to the group
        // - not blocked by the owner of the group ** NOT IMPLEMENTED YET

        $user = [];

        // make an array of users :
        // user0 - inviting user
        // user1 - not a friend
        // user2 - owner of the group
        // user3 - admin of the group
        // user4 - subscriber to the group
        // user5 - already been invited to the group
        // user6 - blocked by the owner of the group
        // user7 - eligible to be invited to the group

        for ($i = 0; $i <= 7; $i++) {
            $user[$i] = User::factory()->create();
            if ($i <= 1) continue;
            Friend::factory()->create(['user_id' => $user[0]->id, 'friend_user_id' => $user[$i]->id,'accepted' => true]);
        }

        // user2 is the owner of the group
        $group = Group::factory()->create(['owner_id' => $user[2]->id]);

        // user0 isn't in the group but falsely claims to be a subscriber
        $response = $this->actingAs($user[0])->postJson('/api/groups/getFriendsToInvite/', [
            'group_id' => $group->id,
            'role' => 'subscriber'
        ]);
        // get a 'forbidden' response
        $response->assertForbidden();

        // user0 joins the group as a subscriber
        GroupUser::factory()->create(['group_id' => $group->id, 'user_id' => $user[0]->id]);
        // user3 joins the group as an admin
        GroupAdmin::factory()->create(['group_id' => $group->id, 'user_id' => $user[3]->id]);
        // user4 joins the group as a subscriber
        GroupUser::factory()->create(['group_id' => $group->id, 'user_id' => $user[4]->id]);
        // user5 has already been invited to the group by user4
        GroupInvite::factory()->create(['group_id' => $group->id, 'user_id' => $user[4]->id, 'invited_user_id' => $user[5]->id]);
        // user6 has blocked the owner of the group
        Block::factory()->create(['user_id' => $user[2]->id, 'blocked_user_id' => $user[6]->id]);

        // user1 gets a list of eligible friends to invite to the group
        $response = $this->actingAs($user[0])->postJson('/api/groups/getFriendsToInvite/', [
            'group_id' => $group->id,
            'role' => 'subscriber'
        ]);

        // the only friend eligible to be invited to join the group should be user8
        $response->assertJsonCount(1)
            ->assertJsonFragment(['user_id' => $user[7]->id]);

        // now loop through all the users and try to invite them to the group
        for ($i = 1; $i <= 7; $i++) {

            $response = $this->actingAs($user[0])->postJson('/api/groups/inviteFriend/', [
                'group_id' => $group->id,
                'role' => 'subscriber',
                'friend_id' => $user[$i]->id
            ]);

            if ($i < 7) $response->assertForbidden();
            else {
                $response->assertStatus(200);
            }

        }

    }

    public function test_users_can_accept_and_delete_invites_to_join_groups(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // user1 makes a group
        $group = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'Another New Test Group', 'private' => 0]);

        // user1 invites user2 to the group
        $group_invite = GroupInvite::factory()->create(['group_id' => $group->id, 'user_id' => $user1->id, 'invited_user_id' => $user2->id]);

        // user2 deletes the invite
        $response = $this->actingAs($user2)->get('api/groups/deleteInvite/' . $group_invite->id);
        $response->assertStatus(200);
        $this->assertDatabaseMissing('group_invites', [
            'group_id' => $group->id,
            'user_id' => $user1->id,
            'invited_user_id' => $user2->id
        ]);

        // user1 invites user2 to the group
        $group_invite = GroupInvite::factory()->create(['group_id' => $group->id, 'user_id' => $user1->id, 'invited_user_id' => $user2->id]);

        // user2 accepts the invite
        $response = $this->actingAs($user2)->post('api/groups/acceptInviteToJoinGroup/', [
            'group_id' => $group->id,
            'invite_id' => $group_invite->id
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseMissing('group_invites', [
            'group_id' => $group->id,
            'user_id' => $user1->id,
            'invited_user_id' => $user2->id
        ]);

        $this->assertDatabaseHas('group_users', [
            'group_id' => $group->id,
            'user_id' => $user2->id
        ]);

    }

    public function test_searching_public_groups_works(): void
    {
        // create two users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // user1 makes two private and public groups each
        $group_private1 = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'First private test group', 'private' => 1]);
        $group_private2 = Group::factory()->create(['owner_id' => $user1->id, 'name' => '2nd private test group', 'private' => 1]);
        $group_public1 = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'First public test group', 'private' => 0]);
        $group_public2 = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'Second public test group', 'private' => 0]);

        // user2 joins the first private group
        GroupUser::factory()->create(['group_id' => $group_private2->id, 'user_id' => $user2->id]);

        // the search only finds public groups that the user is not a member of

        $response = $this->actingAs($user2)->post('/api/groups/search', [
            'group_name_search' => '2nd'
        ]);
        $response->assertStatus(200);
        $response->assertJsonCount(0);

        $response = $this->actingAs($user2)->post('/api/groups/search', [
            'group_name_search' => 'first private'
        ]);
        $response->assertStatus(200);
        $response->assertJsonCount(0);

        $response = $this->actingAs($user2)->post('/api/groups/search', [
            'group_name_search' => 'test'
        ]);
        $response->assertStatus(200);
        $response->assertJsonCount(2);

        $this->assertEqualsCanonicalizing(
            [$group_public1->id, $group_public2->id],
            array_column($response->json(), 'id')
        );

        // user2 joins the first public group
        GroupUser::factory()->create(['group_id' => $group_public1->id, 'user_id' => $user2->id]);
        // the same search should not return the group user2 is a member of
        $response = $this->actingAs($user2)->post('/api/groups/search', [
            'group_name_search' => 'test'
        ]);
        $response->assertStatus(200);
        $response->assertJsonCount(1);
        $response->assertJsonFragment(['id' => $group_public2->id]);

        // someone not logged in should be able to see both public groups
        auth()->logout();
        $response = $this->post('/api/groups/search', [
            'group_name_search' => 'test'
        ]);
        $response->assertStatus(200);
        $response->assertJsonCount(2);

        $this->assertEqualsCanonicalizing(
            [$group_public1->id, $group_public2->id],
            array_column($response->json(), 'id')
        );
    }

    public function test_users_cannot_see_or_join_groups_owned_by_blocked_user(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // user1 makes a group
        $group = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'Another New Test Group', 'private' => 0]);

        // check that user2 can see user1's group
        $response = $this->actingAs($user2)->get('/groups/another_new_test_group');
        $response->assertStatus(200);

        // user1 blocks user2
        $block = Block::factory()->create(['user_id' => $user1->id, 'blocked_user_id' => $user2->id]);
        // check that user2 cannot see the group
        $response = $this->actingAs($user2)->get('/groups/new_test_group');
        $response->assertStatus(404);
        // check that user2 cannot join the group
        $response = $this->actingAs($user2)->get('/api/groups/joinPublicGroup/' . $group->id);
        $response->assertStatus(403);

        // switch the block direction
        Block::where('id', $block->id)->delete();
        // user2 blocks user1
        $block = Block::factory()->create(['user_id' => $user2->id, 'blocked_user_id' => $user1->id]);
        // check that user2 cannot see the group
        $response = $this->actingAs($user2)->get('/groups/new_test_group');
        $response->assertStatus(404);
        // check that user2 cannot join the group
        $response = $this->actingAs($user2)->get('/api/groups/joinPublicGroup/' . $group->id);
        $response->assertStatus(403);
    }

    public function test_that_admins_and_owners_can_make_subscribers_admins(): void
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();
        $user4 = User::factory()->create();

        // user1 makes a group
        $group = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'Another New Test Group', 'private' => 0]);

        // user2 becomes admin of the group
        GroupAdmin::factory()->create(['group_id' => $group->id, 'user_id' => $user2->id]);
        // user3 and user4 become subscribers of the group
        GroupUser::factory()->create(['group_id' => $group->id, 'user_id' => $user3->id]);
        GroupUser::factory()->create(['group_id' => $group->id, 'user_id' => $user4->id]);

        // check that user3 cannot make user4 an admin because user3 is a subscriber
        $response = $this->actingAs($user3)->postJson('/api/groups/changeMemberRole/', [
            'user_id' => $user4->id,
            'new_role' => 'admin',
            'group_id' => $group->id,
            'group_role' => 'subscriber',
        ]);
        $response->assertStatus(422);

        // check that user3 cannot make user4 an admin even if user3 claims to be an admin
        $response = $this->actingAs($user3)->postJson('/api/groups/changeMemberRole/', [
            'user_id' => $user4->id,
            'new_role' => 'admin',
            'group_id' => $group->id,
            'group_role' => 'admin',
        ]);
        $response->assertStatus(403);

        // check that user2 can make user4 an admin because user2 is an admin
        $response = $this->actingAs($user2)->postJson('/api/groups/changeMemberRole/', [
            'user_id' => $user4->id,
            'new_role' => 'admin',
            'group_id' => $group->id,
            'group_role' => 'admin',
        ]);
        $response->assertStatus(200);
        // check database
        $this->assertDatabaseMissing('group_users', ['group_id' => $group->id, 'user_id' => $user4->id]);
        $this->assertDatabaseHas('group_admins', ['group_id' => $group->id, 'user_id' => $user4->id]);

        // user2 makes user4 back into a subscriber
        $response = $this->actingAs($user2)->postJson('/api/groups/changeMemberRole/', [
            'user_id' => $user4->id,
            'new_role' => 'subscriber',
            'group_id' => $group->id,
            'group_role' => 'admin',
        ]);
        $response->assertStatus(200);
        // check database
        $this->assertDatabaseMissing('group_admins', ['group_id' => $group->id, 'user_id' => $user4->id]);
        $this->assertDatabaseHas('group_users', ['group_id' => $group->id, 'user_id' => $user4->id]);

        // check that user1 can make user4 an admin because user2 is an admin
        $response = $this->actingAs($user1)->postJson('/api/groups/changeMemberRole/', [
            'user_id' => $user4->id,
            'new_role' => 'admin',
            'group_id' => $group->id,
            'group_role' => 'owner',
        ]);
        $response->assertStatus(200);
        // check database
        $this->assertDatabaseMissing('group_users', ['group_id' => $group->id, 'user_id' => $user4->id]);
        $this->assertDatabaseHas('group_admins', ['group_id' => $group->id, 'user_id' => $user4->id]);

        // user1 makes user4 back into a subscriber
        $response = $this->actingAs($user1)->postJson('/api/groups/changeMemberRole/', [
            'user_id' => $user4->id,
            'new_role' => 'subscriber',
            'group_id' => $group->id,
            'group_role' => 'owner',
        ]);
        $response->assertStatus(200);
        // check database
        $this->assertDatabaseMissing('group_admins', ['group_id' => $group->id, 'user_id' => $user4->id]);
        $this->assertDatabaseHas('group_users', ['group_id' => $group->id, 'user_id' => $user4->id]);

        // check that trying to make user4 a subscriber when they already are doesn't do anything or cause problems
        $response = $this->actingAs($user1)->postJson('/api/groups/changeMemberRole/', [
            'user_id' => $user4->id,
            'new_role' => 'subscriber',
            'group_id' => $group->id,
            'group_role' => 'owner',
        ]);
        $response->assertStatus(404);
        // check database
        $this->assertDatabaseMissing('group_admins', ['group_id' => $group->id, 'user_id' => $user4->id]);
        $this->assertDatabaseHas('group_users', ['group_id' => $group->id, 'user_id' => $user4->id]);

        // make user4 an admin again
        $response = $this->actingAs($user1)->postJson('/api/groups/changeMemberRole/', [
            'user_id' => $user4->id,
            'new_role' => 'admin',
            'group_id' => $group->id,
            'group_role' => 'owner',
        ]);

        // try the previous test again but trying to make user4 into an admin when they already are
        $response = $this->actingAs($user1)->postJson('/api/groups/changeMemberRole/', [
            'user_id' => $user4->id,
            'new_role' => 'admin',
            'group_id' => $group->id,
            'group_role' => 'owner',
        ]);
        $response->assertStatus(404);
        // check database
        $this->assertDatabaseHas('group_admins', ['group_id' => $group->id, 'user_id' => $user4->id]);
        $this->assertDatabaseMissing('group_users', ['group_id' => $group->id, 'user_id' => $user4->id]);

    }

}
