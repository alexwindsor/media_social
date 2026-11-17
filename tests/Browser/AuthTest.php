<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;

use Illuminate\Support\Sleep;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AuthTest extends DuskTestCase
{

    use DatabaseTruncation;

    public function test_register(): void
    {


        $this->browse(function (Browser $browser) {

            $browser->visit('/');

            // Sleep::for(30)->minutes();


            $browser->assertGuest();

            $browser->clickLink('Register');
            $browser->waitForLocation('/register');
            $browser->type('@username', 'alex_testing');
            $browser->type('@email', 'alex_testing@example.com');
            $browser->type('@password', 'wordpass');
            $browser->type('@password_confirmation', 'wordpass');
            $browser->press('Register');

            $browser->waitForLocation('/verify_email');
            $browser->assertSee('Welcome alex_testing');
            $browser->assertAuthenticated();

            $user = User::where('username', 'alex_testing')->first();
            $this->assertFalse($user->hasVerifiedEmail());

            // change this to properly test the email notification when email is working in the real world
            $verification_link = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(60),
                ['id' => $user->id, 'hash' => sha1($user->email)]
            );

            $browser->visit($verification_link);
            $browser->waitForLocation('/edit_profile');
            $browser->assertQueryStringHas('just_registered');

            $browser->assertAuthenticated();

            $browser->logout();
        });

    }


    public function test_login(): void
    {

        $user = User::factory()->create([
                'username' => 'alex_testing',
                'email' => 'alex_testing@example.com',
                'password' => 'forgotten']
        );

        $this->browse(function (Browser $browser) use ($user) {

            // Sleep::for(30)->minutes();

            $browser->assertGuest();
            $browser->visit('/login');

            // test Forgot password - email a password reset link feature
            $browser->type('@username_email', 'alex_testing@example.com');

            $browser->click('@forgot_password_checkbox');
            $browser->assertDisabled('@password');

            $browser->click('@submit');

            $browser->waitForLocation('/login');

            Sleep::for(2)->seconds();

            DB::table('password_reset_tokens')
                ->where('email', 'alex_testing@example.com')
                ->delete();

            // $browser->pause(30000);

            $token = Password::broker()->createToken($user);
            $browser->visit('/reset-password/'.$token.'?email='.urlencode($user->email));

            // Sleep::for(30)->minutes();

            $browser->type('@password', 'wordpass');
            $browser->type('@password_confirmation', 'wordpass');

            // Sleep::for(30)->minutes();

            $browser->press('@submit');

            // $browser->pause(30000);

            $browser->waitForLocation('/login');
            $browser->assertQueryStringHas('email', 'alex_testing@example.com');

            $browser->type('@username_email', 'alex_testing@example.com');
            $browser->type('@password', 'wordpass');
            $browser->press('@submit');

            $browser->waitForLocation('/');

            $browser->assertAuthenticated();

        });

    }


    public function test_logout(): void
    {

        User::factory()->create(['username' => 'alex_testing', 'password' => 'wordpass']);

        $this->browse(function (Browser $browser) {

            $browser->loginAs(1);

            $browser->visit('/');
            $browser->assertAuthenticated();
            $browser->visit('/logout');
            $browser->click('@logout_button');
            $browser->waitForLocation('/');
            $browser->assertGuest();

        });

    }


}
