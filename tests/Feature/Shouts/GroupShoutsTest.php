<?php

namespace Tests\Feature\Shouts;

use App\Models\Block;
use App\Models\Follow;
use App\Models\Friend;
use App\Models\Group;
use App\Models\GroupAdmin;
use App\Models\GroupUser;
use App\Models\Save;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use App\Models\User;
use App\Models\Shout;

class GroupShoutsTest extends TestCase
{
    use RefreshDatabase;

    // HOME page
    public function test_users_see_the_correct_shouts_on_the_HOME_page(): void
    {
        Artisan::call('migrate:fresh');

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // user1 makes a private group
        $group = Group::factory()->create(['owner_id' => $user1->id, 'private' => 1]);
        // user1 makes a shout in that group
        $shout1 = Shout::factory()->create(['user_id' => $user1->id, 'group_id' => $group->id, 'private' => 1]);

        // check that user1 can see their own private shout in their own private group
        $this->actingAs($user1);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);

        // check that user2 cannot see user1's private shout in user1's private group
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(0, $shouts);

        // user1 and user2 become friends
        Friend::factory()->create([
            'user_id' => 1,
            'friend_user_id' => 2,
            'accepted' => true
        ]);

        // check that user2 still cannot see user1's private shout in user1's own private group despite being friends
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(0, $shouts);

        // user2 subscribes to the group
        GroupUser::create(['group_id' => $group->id, 'user_id' => $user2->id]);

        // check that user2 can now see user1's private shout in user1's own private group, now that user2 is subscribed to the private group
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);

        // user1 blocks user2
        Block::create(['user_id' => $user1->id, 'blocked_user_id' => $user2->id]);
        // check that user2 can't now see the shout
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(0, $shouts);
        // repeat with blocked users swapped
        Block::where('id', 1)->update(['user_id' => $user2->id, 'blocked_user_id' => $user1->id]);
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(0, $shouts);

        Block::where('id', 1)->delete();

        // user2 now becomes an admin of the group
        GroupUser::where(['group_id' => $group->id, 'user_id' => $user2->id])->delete();
        GroupAdmin::create(['group_id' => $group->id, 'user_id' => $user2->id]);

        // check that user2 can still see the shout
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);

        // repeat above tests when user1 and user2 are not friends
        Friend::where([
            'user_id' => 1,
            'friend_user_id' => 2,
            'accepted' => true
        ])->delete();

        // user2 is subscribed to the group
        GroupAdmin::where(['group_id' => $group->id, 'user_id' => $user2->id])->delete();
        GroupUser::create(['group_id' => $group->id, 'user_id' => $user2->id]);

        // check that user2 can see user1's private post in their private group despite them not being friends
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);

        // user2 now becomes an admin of the group
        GroupUser::where(['group_id' => $group->id, 'user_id' => $user2->id])->delete();
        GroupAdmin::create(['group_id' => $group->id, 'user_id' => $user2->id]);

        // check that user2 can see user1's private post in their private group despite them not being friends
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);

        // user2 is subscribed to the group and makes a shout to the group
        GroupAdmin::where(['group_id' => $group->id, 'user_id' => $user2->id])->delete();
        GroupUser::create(['group_id' => $group->id, 'user_id' => $user2->id]);

        $shout2 = Shout::factory()->create(['user_id' => $user2->id, 'group_id' => $group->id, 'private' => 1]);
        // now there are two shouts in the group, one from user1 and another from user2

        // check that user1 can see user2's private shout in user1's private group despite them not being friends
        $this->actingAs($user1);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('user_id')->toArray();
        $this->assertCount(2, $shouts);

        // user1 blocks user2
        Block::create(['user_id' => $user1->id, 'blocked_user_id' => $user2->id]);

        // check that user2 can't now see the shout
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id', 'user_id')->toArray();
        $this->assertCount(1, $shouts);
        // repeat with blocked users swapped
        Block::where('id', 2)->update(['user_id' => $user2->id, 'blocked_user_id' => $user1->id]);
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);

        Block::where('id', 2)->delete();


        // make the group and the shouts public
        $group->private = 0;
        $group->save();
        $shout1->private = 0;
        $shout1->save();
        $shout2->private = 0;
        $shout2->save();

        // check that user1 and user2 can still see each other's posts
        $this->actingAs($user1);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->actingAs($user2);
        $shouts = Shout::getShouts();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);

    }

    // FEED (/shouts) page
    public function test_users_see_the_correct_shouts_on_the_FEED_page(): void
    {

        Artisan::call('migrate:fresh');

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // user1 makes a private group and a public group
        $group1 = Group::factory()->create(['owner_id' => $user1->id, 'private' => 1]);
        $group2 = Group::factory()->create(['owner_id' => $user1->id, 'private' => 0]);
        // user1 makes a shout in each group
        Shout::factory()->create(['user_id' => $user1->id, 'group_id' => $group1->id, 'private' => 1, 'created_at' => now()->subMinutes(10)]);
        Shout::factory()->create(['user_id' => $user1->id, 'group_id' => $group2->id, 'private' => 0, 'created_at' => now()]);



        // check that user1 can see both these shouts in their feed
        $this->actingAs($user1);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);

        // check that user2 cannot see either posts in user1's private shout in user1's private group
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(0, $shouts);

        // user2 follows user1
        Follow::factory()->create([
            'user_id' => 2,
            'following_user_id' => 1,
        ]);

        // check that user2 can see user1's public group post but not the private one
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals(['2'], $shouts);

        // user2 becomes friends with user1
        Follow::where('id', 1)->delete();
        Friend::factory()->create(
            ['user_id' => 1, 'friend_user_id' => 2, 'accepted' => true]
        );

        // check that user2 can still see user1's public group post but not the private one
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals(['2'], $shouts);

        // user2 becomes a subscriber to both groups
        GroupUser::create(['group_id' => $group1->id, 'user_id' => $user2->id]);
        GroupUser::create(['group_id' => $group2->id, 'user_id' => $user2->id]);

        // check that user2 can now see both user1's public group post and the private one
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['2', '1'], $shouts);

        // user1 and user2 are no longer friends
        Friend::where('user_id', 1)->where('friend_user_id', 2)->delete();

        // check that user2 can still see both user1's public group post and the private one
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['2', '1'], $shouts);

        // user1 and user2 are friends again
        Friend::factory()->create(
            ['user_id' => 1, 'friend_user_id' => 2,'accepted' => true]
        );

        // user2 becomes an admin to both groups
        GroupUser::where('group_id', $group1->id)->where('user_id', $user2->id)->delete();
        GroupUser::where('group_id', $group2->id)->where('user_id', $user2->id)->delete();
        GroupAdmin::create(['group_id' => $group1->id, 'user_id' => $user2->id]);
        GroupAdmin::create(['group_id' => $group2->id, 'user_id' => $user2->id]);

        // check that user2 can now see both user1's public group post and the private one
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['2', '1'], $shouts);

        // user1 and user2 are no longer friends
        Friend::where('user_id', 1)->where('friend_user_id', 2)->delete();

        // check that user2 can still see both user1's public group post and the private one
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['2', '1'], $shouts);

        // user2 posts a shout to both groups
        Shout::factory()->create(['user_id' => $user2->id, 'group_id' => $group1->id, 'private' => 1, 'created_at' => now()->subMinutes(10)]);
        Shout::factory()->create(['user_id' => $user2->id, 'group_id' => $group2->id, 'private' => 0, 'created_at' => now()]);

        // check that user1 can see both of user2's posts on the groups they own despite not being friends with user2
        $this->actingAs($user1);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(4, $shouts);

        // user1 blocks user2
        Friend::where('user_id', 1)->where('friend_user_id', 2)->delete();
        Block::create(['user_id' => $user1->id, 'blocked_user_id' => $user2->id]);

        // user1 becomes a subscriber to both groups
        GroupAdmin::where(['group_id' => $group1->id, 'user_id' => $user2->id])->delete();
        GroupAdmin::where(['group_id' => $group2->id, 'user_id' => $user2->id])->delete();
        GroupUser::create(['group_id' => $group1->id, 'user_id' => $user2->id]);
        GroupUser::create(['group_id' => $group2->id, 'user_id' => $user2->id]);

        // check that user2 can not see either of user1's posts, only their own
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['4', '3'], $shouts);

        // user2 becomes an admin to both groups
        GroupUser::where('group_id', $group1->id)->where('user_id', $user2->id)->delete();
        GroupUser::where('group_id', $group2->id)->where('user_id', $user2->id)->delete();
        GroupAdmin::create(['group_id' => $group1->id, 'user_id' => $user2->id]);
        GroupAdmin::create(['group_id' => $group2->id, 'user_id' => $user2->id]);

        // check that user2 can not see either of user1's posts, only their own
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['4', '3'], $shouts);

        // swap the blocks around - ie. user2 blocked user1 and repeat above tests
        Block::where('user_id', $user1->id)->where('blocked_user_id', $user2->id)->update(['user_id' => $user2->id, 'blocked_user_id' => $user1->id]);

        // user1 becomes a subscriber to both groups
        GroupAdmin::where(['group_id' => $group1->id, 'user_id' => $user2->id])->delete();
        GroupAdmin::where(['group_id' => $group2->id, 'user_id' => $user2->id])->delete();
        GroupUser::create(['group_id' => $group1->id, 'user_id' => $user2->id]);
        GroupUser::create(['group_id' => $group2->id, 'user_id' => $user2->id]);

        // check that user2 can not see either of user1's posts
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['4', '3'], $shouts);

        // user2 becomes an admin to both groups
        GroupUser::where('group_id', $group1->id)->where('user_id', $user2->id)->delete();
        GroupUser::where('group_id', $group2->id)->where('user_id', $user2->id)->delete();
        GroupAdmin::create(['group_id' => $group1->id, 'user_id' => $user2->id]);
        GroupAdmin::create(['group_id' => $group2->id, 'user_id' => $user2->id]);

        // check that user2 can not see either of user1's posts
        $this->actingAs($user2);
        $shouts = Shout::getShoutsFeed();
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals(['4', '3'], $shouts);

    }

    // GROUP page
    public function test_users_see_the_correct_shouts_on_the_GROUP_page(): void
    {
        Artisan::call('migrate:fresh');

        // make three users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        // user1 makes a private group and a public group
        $group1 = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'private_group', 'private' => 1]);
        $group2 = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'public_group', 'private' => 0]);
        // user1 makes a shout in each group
        $shout1 = Shout::factory()->create(['user_id' => $user1->id, 'group_id' => $group1->id, 'private' => 1, 'created_at' => now()->subMinutes(50)]);
        $shout2 = Shout::factory()->create(['user_id' => $user1->id, 'group_id' => $group2->id, 'private' => 0, 'created_at' => now()->subMinutes(60)]);

        // user2 and user3 join each group
        GroupUser::create(['group_id' => $group1->id, 'user_id' => $user2->id]);
        GroupUser::create(['group_id' => $group2->id, 'user_id' => $user2->id]);
        GroupUser::create(['group_id' => $group1->id, 'user_id' => $user3->id]);
        GroupUser::create(['group_id' => $group2->id, 'user_id' => $user3->id]);

        // user2 makes a shout in each group
        $shout3 = Shout::factory()->create(['user_id' => $user2->id, 'group_id' => $group1->id, 'private' => 1, 'created_at' => now()->subMinutes(70)]);
        $shout4 = Shout::factory()->create(['user_id' => $user2->id, 'group_id' => $group2->id, 'private' => 0, 'created_at' => now()->subMinutes(80)]);

        // user3 makes a shout in each group
        $shout5 = Shout::factory()->create(['user_id' => $user3->id, 'group_id' => $group1->id, 'private' => 1, 'created_at' => now()->subMinutes(90)]);
        $shout6 = Shout::factory()->create(['user_id' => $user3->id, 'group_id' => $group2->id, 'private' => 0, 'created_at' => now()->subMinutes(100)]);


        // user2 blocks user3
        Block::create(['user_id' => $user2->id, 'blocked_user_id' => $user3->id]);

        // check that user3 cannot see user2's shouts on either group
        $this->actingAs($user3);
        $shouts = Group::getShoutsForGroup($group1->id);
        $shouts = $shouts->pluck('user_id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$user1->id, $user3->id], $shouts);
        $shouts = Group::getShoutsForGroup($group2->id);
        $shouts = $shouts->pluck('user_id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$user1->id, $user3->id], $shouts);

        // check that user2 cannot see user3's shouts on either group
        $this->actingAs($user2);
        $shouts = Group::getShoutsForGroup($group1->id);
        $shouts = $shouts->pluck('user_id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$user1->id, $user2->id], $shouts);
        $shouts = Group::getShoutsForGroup($group2->id);
        $shouts = $shouts->pluck('user_id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$user1->id, $user2->id], $shouts);

        // user1 blocks user2
        // testing the api route here to make sure that the code that deletes posts works
        $this->actingAs($user1)
            ->postJson('/api/user/block', [
                'blocked_user_id' => $user2->id,
            ]);

        // check that user2's shouts have been removed from user1's groups
        $this->assertDatabaseMissing('shouts', ['id' => $shout3->id]);
        $this->assertDatabaseMissing('shouts', ['id' => $shout4->id]);

        // remove the block
        Block::where('user_id', $user1->id)->where('blocked_user_id', $user2->id)->delete();
        // user2 makes a shout in the private group again
        $shout3 = Shout::factory()->create(['user_id' => $user2->id, 'group_id' => $group1->id, 'private' => 1, 'created_at' => now()->subMinutes(70)]);

        // user2 blocks user1
        // same test as above but the other way round
        $this->actingAs($user2)
            ->postJson('/api/user/block', [
                'blocked_user_id' => $user1->id,
            ]);

        // check that user2's shouts have been removed from user1's groups
        $this->assertDatabaseMissing('shouts', ['id' => $shout3->id]);
        $this->assertDatabaseMissing('shouts', ['id' => $shout4->id]);

    }

    // USER SHOUTS page
    public function test_users_see_the_correct_shouts_on_the_USER_SHOUTS_page(): void
    {
        Artisan::call('migrate:fresh');

        // make two users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // user1 makes a private group and a public group, then another private group
        $group1 = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'private_group1', 'private' => 1]);
        $group2 = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'public_group', 'private' => 0]);
        $group3 = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'private_group2', 'private' => 1]);
        // user1 makes a shout in each group
        $shout1 = Shout::factory()->create(['user_id' => $user1->id, 'group_id' => $group1->id, 'private' => 1, 'created_at' => now()->subMinutes(50)]);
        $shout2 = Shout::factory()->create(['user_id' => $user1->id, 'group_id' => $group2->id, 'private' => 0, 'created_at' => now()->subMinutes(60)]);
        $shout3 = Shout::factory()->create(['user_id' => $user1->id, 'group_id' => $group3->id, 'private' => 1, 'created_at' => now()->subMinutes(70)]);

        // check that user2 can see the public shout but not the private shout
        $this->actingAs($user2);
        $shouts = Shout::getShoutsByUser($user1->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals([$shout2->id], $shouts);

        // user2 joins group3
        GroupUser::create(['group_id' => $group3->id, 'user_id' => $user2->id]);

        // check that user2 can see the public shout as well as the private shout in the group that they are in (despite not being friends)
        $this->actingAs($user2);
        $shouts = Shout::getShoutsByUser($user1->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$shout2->id, $shout3->id], $shouts);

        // user2 becomes an admin of group3
        GroupUser::where(['group_id' => $group3->id, 'user_id' => $user2->id])->delete();
        GroupAdmin::create(['group_id' => $group3->id, 'user_id' => $user2->id]);

        // repeat previous test with user2 as admin of group3
        $this->actingAs($user2);
        $shouts = Shout::getShoutsByUser($user1->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$shout2->id, $shout3->id], $shouts);

        // user1 and user2 become friends
        Friend::factory()->create(['user_id' => 1, 'friend_user_id' => 2,'accepted' => true]);

        // repeat previous test with user1 and user2 as friends, still shouldn't see the private shout in group2 because user2 is not linked to it
        $this->actingAs($user2);
        $shouts = Shout::getShoutsByUser($user1->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$shout2->id, $shout3->id], $shouts);

    }

    // USER SAVES page
    public function test_users_see_the_correct_shouts_on_the_SAVED_SHOUTS_page(): void
    {
        Artisan::call('migrate:fresh');

        // make two users
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();

        // user1 makes a private group and a public group, then another private group
        $group1 = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'private_group1', 'private' => 1]);
        $group2 = Group::factory()->create(['owner_id' => $user1->id, 'name' => 'public_group', 'private' => 0]);
        // user1 makes a shout in each group
        $shout1 = Shout::factory()->create(['user_id' => $user1->id, 'group_id' => $group1->id, 'private' => 1, 'created_at' => now()->subMinutes(50)]);
        $shout2 = Shout::factory()->create(['user_id' => $user1->id, 'group_id' => $group2->id, 'private' => 0, 'created_at' => now()->subMinutes(60)]);

        // user3 joins user1's private group
        GroupUser::create(['group_id' => $group1->id, 'user_id' => $user3->id]);

        // user3 saves both of user1's shouts
        Save::create(['user_id' => $user3->id, 'shout_id' => $shout1->id]);
        Save::create(['user_id' => $user3->id, 'shout_id' => $shout2->id]);

        // check that user2 can see the public shout but not the private shout on user3's saves page
        $this->actingAs($user2);
        $shouts = Shout::getSavedShouts($user3->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals([$shout2->id], $shouts);

        // user2 becomes friends with user1
        Friend::factory()->create(['user_id' => $user2->id, 'friend_user_id' => $user1->id,'accepted' => true]);

        // check that user2 still can't see the private shout
        $this->actingAs($user2);
        $shouts = Shout::getSavedShouts($user3->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(1, $shouts);
        $this->assertEquals([$shout2->id], $shouts);

        // user2 joins user1's private group
        GroupUser::create(['group_id' => $group1->id, 'user_id' => $user2->id]);

        // check that user2 can now see the private post as well
        $this->actingAs($user2);
        $shouts = Shout::getSavedShouts($user3->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$shout1->id, $shout2->id], $shouts);

        // user2 joins user1's private group
        GroupUser::where(['group_id' => $group1->id, 'user_id' => $user2->id])->delete();
        GroupAdmin::create(['group_id' => $group1->id, 'user_id' => $user2->id]);

        // check that user2 can now see the private post as well
        $this->actingAs($user2);
        $shouts = Shout::getSavedShouts($user3->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$shout1->id, $shout2->id], $shouts);

        // user1 and user2 no longer friends
        Friend::where('user_id', $user2->id)->where('friend_user_id', $user1->id)->delete();

        // check that user2 can still see both posts
        $this->actingAs($user2);
        $shouts = Shout::getSavedShouts($user3->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$shout1->id, $shout2->id], $shouts);

        // user3 makes shouts in both groups
        $shout3 = Shout::factory()->create(['user_id' => $user3->id, 'group_id' => $group1->id, 'private' => 1, 'created_at' => now()->subMinutes(50)]);
        $shout4 = Shout::factory()->create(['user_id' => $user3->id, 'group_id' => $group2->id, 'private' => 0, 'created_at' => now()->subMinutes(60)]);

        // user2 saves both of user3's posts
        Save::create(['user_id' => $user2->id, 'shout_id' => $shout3->id]);
        Save::create(['user_id' => $user2->id, 'shout_id' => $shout4->id]);

        // check that user1 can see both of user2's saved shouts
        $this->actingAs($user1);
        $shouts = Shout::getSavedShouts($user2->id);
        $shouts = $shouts->pluck('id')->toArray();
        $this->assertCount(2, $shouts);
        $this->assertEquals([$shout3->id, $shout4->id], $shouts);


    }

}
