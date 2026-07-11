<?php

namespace Tests\Browser;

use App\Models\User;
use Illuminate\Support\Facades\URL;
use Illuminate\Foundation\Testing\DatabaseMigrations;

use Illuminate\Support\Sleep;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class AuthTest extends DuskTestCase
{

    use DatabaseMigrations;

    public function test_register(): void
    {

        $this->browse(function (Browser $browser) {

            $browser->visit('/')
                ->assertSee('media: SOCIAL')
                ->assertSee('Welcome STRANGER');

            $browser->clickLink('Register');

            Sleep::for(1)->seconds();
            $browser->assertPathIs('/register');

            $browser->typeSlowly('@username', 'alex_testing', 12);
            $browser->typeSlowly('@email', 'alex_testing@example.com', 12);
            $browser->typeSlowly('@password', 'wordpass', 12);
            $browser->typeSlowly('@password_confirmation', 'wordpass', 12);

            $browser->press('Register');

            Sleep::for(1)->seconds();
            $browser->assertSee('Welcome alex_testing');
            $browser->assertPathIs('/verify_email');


            // Sleep::for(5)->seconds();

            $user = User::where('username', 'alex_testing')->first();

            // change this to properly test the email notification when email is working in the real world


            // Notification::fake();
            //
            // $verificationUrl = null;
            //
            // Notification::assertSentTo(
            //     $user,
            //     VerifyEmail::class,
            //     function ($notification) use (&$verificationUrl, $user) {
            //         $mailMessage = $notification->toMail($user);
            //         $verificationUrl = $mailMessage->actionUrl;
            //         return true;
            //     }
            // );

            $verification_link = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(60),
                ['id' => $user->id, 'hash' => sha1($user->email)]
            );

            $browser->visit($verification_link);
            Sleep::for(1)->seconds();

            $browser->assertPathIs('/');

            $browser->clickLink('Logout');
            Sleep::for(1)->seconds();
            $browser->assertSee('Are you sure you want to log out ?');

            $browser->assertPathIs('/logout');
            $browser->press('LOGOUT');
            Sleep::for(1)->seconds();

            $browser->assertSee('Welcome STRANGER');
            $browser->assertPathIs('/');
        });

    }


    public function test_login(): void
    {

        $user = User::factory()->create(['username' => 'alex_testing', 'password' => 'wordpass']);

        $this->browse(function (Browser $browser) {

            $browser->visit('/login');
            $browser->assertSee('media: SOCIAL');
            $browser->assertSee('Welcome STRANGER');

            $browser->typeSlowly('@username_email', 'alex_testing', 50);
            $browser->typeSlowly('@password', 'wordpass', 50);

            $browser->press('submit');

            Sleep::for(1)->seconds();
            $browser->assertSee('Welcome alex_testing');
            $browser->assertPathIs('/');


        });

    }




}
