<?php

namespace Tests;

use App\Models\Shout;
use App\Models\User;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Illuminate\Support\Sleep;
use Laravel\Dusk\Browser;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;

abstract class DuskTestCase extends BaseTestCase
{
    use CreatesApplication;

    protected string $url;

    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        if (! static::runningInSail()) {
            static::startChromeDriver(['--port=9515']);
        }
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {

        // dd($this->hasHeadlessDisabled());

        $options = (new ChromeOptions)->addArguments(collect([
            '--start-maximized',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
            '--disable-features=PasswordLeakDetection',
            'credentials_enable_service=false',
            'profile.password_manager_enabled=false',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
            ]);
        })->all());


        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }

    protected function createTables() : void
    {
        // make two users
        User::factory()->create(['username' => 'user1', 'password' => 'wordpass']);
        User::factory()->create(['username' => 'user2', 'password' => 'wordpass']);

        // each user makes a shout
        Shout::factory()->create(['user_id' => 1, 'private' => 0, 'created_at' => now()]);
        Sleep::for(1)->seconds();
        Shout::factory()->create(['user_id' => 2, 'private' => 0, 'created_at' => now()]);
        Sleep::for(1)->seconds();
        Shout::factory()->create(['user_id' => 1, 'private' => 1, 'created_at' => now()]);
        Sleep::for(1)->seconds();
        Shout::factory()->create(['user_id' => 2, 'private' => 1, 'created_at' => now()]);
    }

    protected function browseAsTwoUsers(callable $callback): void
    {
        $this->createTables();

        $this->browse(function (Browser $browser1, Browser $browser2) use ($callback) {

            $browser1->resize(960, 1051);
            $browser2->resize(960, 1051);

            $browser1->move(0, 840);
            $browser2->move(960, 840);

            $browser1->loginAs(User::find(1))->visit($this->url);
            $browser2->loginAs(User::find(2))->visit($this->url);

            $callback($browser1, $browser2);
        });
    }



}
