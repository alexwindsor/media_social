<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;

class RoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_when_not_logged_in(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
    }

    public function test_home_page_when_logged_in(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/');
        $response->assertStatus(200);

        $user->destroy($user->id);
    }

    public function test_edit_profile_page_cannot_be_reached_when_not_logged_in(): void
    {
        $response = $this->get('/edit_profile');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_edit_profile_page_can_be_reached_when_logged_in(): void
    {
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/edit_profile');
        $response->assertStatus(200);

        $user->destroy($user->id);
    }

    public function test_login_page_can_be_reached_when_not_logged_in(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }

    public function test_login_page_cant_be_reached_when_logged_in(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');
        $response->assertStatus(302);
        $response->assertRedirect('/');

        $user->destroy($user->id);
    }

    public function test_logout_page_cannot_be_reached_when_not_logged_in(): void
    {
        $response = $this->get('/logout');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_logout_page_can_be_reached_when_logged_in(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/logout');
        $response->assertStatus(200);

        $user->destroy($user->id);
    }


    public function test_register_page_can_be_reached_when_not_logged_in(): void
    {
        $response = $this->get('/register');
        $response->assertStatus(200);
    }

    public function test_register_page_cannot_be_reached_when_logged_in(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/register');
        $response->assertStatus(302);
        $response->assertRedirect('/');

        $user->destroy($user->id);
    }

    public function test_delete_account_route_cannot_be_reached_when_not_logged_in(): void
    {
        $response = $this->put('/delete_account');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_verify_email_page_can_be_reached_when_logged_in_email_unverified(): void
    {
        // email not verified
        $user = User::factory()->create(['email_verified_at' => null]);
        $response = $this->actingAs($user)->get('/verify_email');
        $response->assertStatus(200);

        $user->destroy($user->id);
    }

    public function test_verify_email_page_can_be_reached_when_logged_in_email_verified(): void
    {
        // email verified
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/verify_email');
        $response->assertStatus(302);
        $response->assertRedirect('/');

        $user->destroy($user->id);
    }

    public function test_verify_email_page_cannot_be_reached_when_not_logged_in(): void
    {
        $response = $this->get('/verify_email');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_reset_password_route_cannot_be_reached_when_logged_in(): void
    {
        // email verified
        $user = User::factory()->create();
        $response = $this->actingAs($user)->get('/reset-password/some_token_here?email=' . $user->email);
        $response->assertStatus(302);
        $response->assertRedirect('/');

        $user->destroy($user->id);
    }

    public function test_reset_password_route_can_be_reached_when_not_logged_in(): void
    {
        $response = $this->get('/reset-password/some_token_here?email=test@test.com');
        $response->assertStatus(200);
    }

    public function test_feed_page_when_logged_in(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/shouts');
        $response->assertStatus(200);

        $user->destroy($user->id);
    }

    public function test_feed_page_redirects_to_login_when_not_logged_in(): void
    {
        $response = $this->get('/shouts');
        $response->assertStatus(302);
        $response->assertRedirect('/login');
    }

    public function test_user_profile_pages_can_be_reached_whether_logged_in_or_not(): void
    {
        $user = User::factory()->create(['username' => 'alex']);

        $response = $this->get('/user/alex');
        $response->assertStatus(200);
        $response = $this->get('/user/alex/shouts');
        $response->assertStatus(200);
        $response = $this->get('/user/alex/saved_shouts');
        $response->assertStatus(200);

        $response = $this->actingAs($user)->get('/user/alex');
        $response->assertStatus(200);
        $response = $this->actingAs($user)->get('/user/alex/shouts');
        $response->assertStatus(200);
        $response = $this->actingAs($user)->get('/user/alex/saved_shouts');
        $response->assertStatus(200);

        $user->destroy($user->id);
    }

    public function test_non_existant_profile_page_gives_a_404(): void
    {
        $response = $this->get('/user/no_such_user/');
        $response->assertStatus(404);
        $response = $this->get('/user/no_such_user/shouts');
        $response->assertStatus(404);
        $response = $this->get('/user/no_such_user/saved_shouts');
        $response->assertStatus(404);
    }




}
