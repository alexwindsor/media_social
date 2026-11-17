<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class EditPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_edit_their_preferences(): void
    {
        $user = User::factory()->create();

        $preferences = [
            'user_preferences.shouts_privacy_default',
            'user_preferences.show_email',
            'user_preferences.show_profile',
            'user_preferences.show_friends',
            'user_preferences.show_followers',
            'user_preferences.show_following',
            'user_preferences.show_saves',
        ];

        for ($value = 0; $value <= 1; $value++) {

            for ($i = 0; $i < count($preferences); $i++) {
                $response = $this->actingAs($user)->put('api/update_user_preferences/' . $preferences[$i], [
                    'value' => $value
                ]);
                $response->assertStatus(200);
            }

            $this->assertDatabaseHas('user_preferences', [
                'user_id' => $user->id,
                'shouts_privacy_default' => $value,
                'show_email' => $value,
                'show_profile' => $value,
                'show_friends' => $value,
                'show_followers' => $value,
                'show_following' => $value,
                'show_saves' => $value,
            ]);
        }

        for ($i = 0; $i < count($preferences); $i++) {
            $response = $this->actingAs($user)->put('api/update_user_preferences/' . $preferences[$i], [
                'value' => 2
            ]);
            $response->assertStatus(200);
        }

        $this->assertDatabaseHas('user_preferences', [
            'user_id' => $user->id,
            'shouts_privacy_default' => 1,
            'show_email' => 2,
            'show_profile' => 1,
            'show_friends' => 2,
            'show_followers' => 1,
            'show_following' => 1,
            'show_saves' => 2,
        ]);

        $user->destroy($user->id);
    }

}
