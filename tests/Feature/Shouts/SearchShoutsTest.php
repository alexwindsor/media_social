<?php

namespace Tests\Feature\Shouts;

use App\Models\Follow;
use App\Models\Group;
use App\Models\Save;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use App\Models\User;
use App\Models\Shout;
use Carbon\Carbon;

class SearchShoutsTest extends TestCase
{
    use RefreshDatabase;


    private User|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Model $user1;
    private User|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Model $user2;
    private Shout|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Model $shout1;
    private Shout|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Model $shout2;
    private Shout|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Model $shout3;
    private Shout|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Model $shout4;
    private Group|\Illuminate\Database\Eloquent\Collection|\Illuminate\Database\Eloquent\Model $group;

    private function initialize($group = false)
    {
        $this->user1 = User::factory()->create(['username' => 'robert']);
        $this->user2 = User::factory()->create(['username' => 'alice']);

        $group_id = null;

        if ($group) {
            $this->group = Group::factory()->create(['owner_id' => 1, 'private' => 0]);
            $group_id = $this->group->id;
        }

        $this->shout1 = Shout::factory()->create([
            'user_id' => $this->user1->id,
            'text' => 'This is a blue test to test filtering shouts.',
            'group_id' => $group_id,
            'private' => 0
        ]);
        $this->shout2 = Shout::factory()->create([
            'user_id' => $this->user1->id,
            'text' => 'This is a green test to test filtering shouts.',
            'group_id' => $group_id,
            'private' => 0
        ]);

        $this->shout3 = Shout::factory()->create([
            'user_id' => $this->user2->id,
            'text' => 'This is a blue test to test filtering shouts.',
            'group_id' => $group_id,
            'private' => 0
        ]);
        $this->shout4 = Shout::factory()->create([
            'user_id' => $this->user2->id,
            'text' => 'This is a green test to test filtering shouts.',
            'group_id' => $group_id,
            'private' => 0
        ]);
    }

    private function apply_filter_test(string $scope_name, $id = null)
    {
        $class_name = $scope_name === 'getShoutsForGroup' ? Group::class : Shout::class;

        $shouts = $class_name::$scope_name($id)
            ->applySearchFilters('blue', null)
            ->paginate(10)
            ->withQueryString();

        $this->assertEqualsCanonicalizing(
            [$this->shout1->id, $this->shout3->id],
            $shouts->getCollection()->pluck('id')->all()
        );

        $shouts = $class_name::$scope_name($id)
            ->applySearchFilters(null, 'alice')
            ->paginate(10)
            ->withQueryString();

        $this->assertEqualsCanonicalizing(
            [$this->shout3->id, $this->shout4->id],
            $shouts->getCollection()->pluck('id')->all()
        );

        $shouts = $class_name::$scope_name($id)
            ->applySearchFilters('green', 'alice')
            ->paginate(10)
            ->withQueryString();

        $this->assertEqualsCanonicalizing(
            [$this->shout4->id],
            $shouts->getCollection()->pluck('id')->all()
        );

    }


    public function test_filters_work_on_home_page(): void
    {
        $this->initialize();
        $this->apply_filter_test('getShouts');
    }

    public function test_filters_work_on_feed_page(): void
    {
        Artisan::call('migrate:fresh');
        $this->initialize();

        // user1 and user2 follow so that user1 sees user2's posts in his feed
        Follow::factory()->create(['user_id' => $this->user1->id, 'following_user_id' => $this->user2->id]);

        $this->actingAs($this->user1);
        $this->apply_filter_test('getShoutsFeed');
    }

    public function test_filters_work_on_user_shouts_page(): void
    {
        Artisan::call('migrate:fresh');

        $this->user1 = User::factory()->create();

        $this->shout1 = Shout::factory()->create([
            'user_id' => $this->user1->id,
            'text' => 'This is a blue test to test filtering shouts.',
            'private' => 0
        ]);
        $this->shout2 = Shout::factory()->create([
            'user_id' => $this->user1->id,
            'text' => 'This is a green test to test filtering shouts.',
            'private' => 0
        ]);

        $shouts = Shout::getShoutsByUser($this->user1->id)
            ->applySearchFilters('green', null)
            ->paginate(10)
            ->withQueryString();

        $this->assertEqualsCanonicalizing(
            [$this->shout2->id],
            $shouts->getCollection()->pluck('id')->all()
        );
    }

    public function test_filters_work_on_saved_shouts_page(): void
    {
        Artisan::call('migrate:fresh');

        $this->initialize();
        $user3 = User::factory()->create();

        // user3 saves all of the other shouts so they appear in their saved_shouts page
        Save::factory()->create(['user_id' => $user3, 'shout_id' => $this->shout1->id]);
        Save::factory()->create(['user_id' => $user3, 'shout_id' => $this->shout2->id]);
        Save::factory()->create(['user_id' => $user3, 'shout_id' => $this->shout3->id]);
        Save::factory()->create(['user_id' => $user3, 'shout_id' => $this->shout4->id]);

        $this->apply_filter_test('getSavedShouts', $user3->id);
    }

    public function test_filters_work_on_groups_page(): void
    {
        Artisan::call('migrate:fresh');

        $this->initialize(true);
        $this->apply_filter_test('getShoutsForGroup', $this->group->id);
    }

}
