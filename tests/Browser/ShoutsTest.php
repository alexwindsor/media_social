<?php

namespace Tests\Browser;

use App\Models\Shout;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;

use Illuminate\Support\Sleep;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ShoutsTest extends DuskTestCase
{

    use DatabaseTruncation;

    public function test_making_a_shout(): void
    {

        $user = User::factory()->create(['username' => 'user1']);

        $this->browse(function (Browser $browser) {

            $browser->loginAs(1);

            $shout_page_routes = [
                '/',
                '/shouts',
                '/user/user1/shouts'
            ];

            for ($i = 0; $i < count($shout_page_routes); $i++) {

                $shout_id = $i + 1;

                $browser->visit($shout_page_routes[$i]);

                // make the shout
                $browser->type('@shout_box', 'this is a test shout');
                $browser->press('@submit');

                // check that it appears
                $browser->waitFor('@shout_' . $shout_id);
                $browser->assertSeeIn('@toggle_private_public_shout_' . $shout_id, 'private');
                $this->assertTrue(Shout::where('id', $shout_id)->exists());

                // check that the private / public toggle button works
                $browser->click('@toggle_private_public_shout_' . $shout_id);
                $browser->waitForTextIn('@toggle_private_public_shout_' . $shout_id, 'public');
                $this->assertTrue(Shout::where('id', $shout_id)->where('private', 0)->exists());
                $browser->click('@toggle_private_public_shout_' . $shout_id);
                $browser->waitForTextIn('@toggle_private_public_shout_' . $shout_id, 'private');
                $this->assertTrue(Shout::where('id', $shout_id)->where('private', 1)->exists());

                // test deleting the post
                $browser->click('@delete_shout_' . $shout_id);
                $browser->acceptDialog();
                $browser->waitUntilMissing('@shout_' . $shout_id);
                $this->assertFalse(Shout::where('id', $shout_id)->exists());
            }





            // $browser->pause(30000);




        });




    }



}
