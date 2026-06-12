<?php

namespace App\Http\Controllers;
use App\Models\Shout;
use App\Models\User;
use App\Models\Friend;
use App\Models\Block;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ShoutController extends Controller
{
    // all public shouts if not logged in
    public function index(): \Inertia\Response
    {
        return Inertia::render('Shouts', [
            'shouts' => Inertia::scroll(Shout::getShouts()->paginate(10))
        ]);
    }

    // feed - shouts from friends and people being followed
    public function feed(): \Inertia\Response
    {
        return Inertia::render('Shouts', [
            'shouts' => Inertia::scroll(Shout::getShoutsFeed()->paginate(10)),
            'page' => 'feed'
        ]);
    }

    public function getUsers() {

        $field = request()->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['integer', 'distinct']
        ]);

        return User::getShoutsUserData($field['user_ids'])->keyBy('id');
    }

    // shouts from a particular user
    public function showUserShouts(string $username): \Inertia\Response|\Illuminate\Http\RedirectResponse
    {
        $authId = auth()->id();

        // if user is looking at their own shouts page then we can hard code the user object
        if ($authId && $username === auth()->user()->username) {
            $user = (object) [
                'id' => $authId,
                'username' => $username,
                'show_saves' => 1
            ];
        }
        else {
            $user_data = User::getUserFieldsByUsername($username, [
                'users.id',
                'user_preferences.show_saves'
            ]);
            // if there is no such user then abort
            if (! $user_data) abort(404);

            // also, abort if user is blocked from logged in user
            if ($authId && Block::isBlocked($user_data->id)) abort(404);

            $user = (object) [
                'id' => $user_data->id,
                'username' => $username,
                'show_saves' => $user_data->show_saves
            ];
        }

        $private = 0;

        // if you are looking at your own page
        if ($authId === $user->id) $private = 1;

        // if you are logged in and not looking at your own page, check to see if you are friends
        elseif ($authId && Friend::isFriendsWith($user->id)) $private = 1;

        return Inertia::render('Shouts', [
            'shouts' => Inertia::scroll(
                Shout::getShoutsByUser($user, $authId, $private)
                    ->latest()
                    ->paginate(10)
            ),
            'user' => $user,
            'page' => 'user_shouts'
        ]);
    }


    // show all the shouts that are saved by a particular user
    public function savedShouts(string $username) {

        $authId = auth()->id();

        // are they looking at their own saved shouts?
        if ($authId && $username === auth()->user()->username) {
            $user = (object) ['id' => $authId];
        }

        else {
            $user_preferences = User::getUserFieldsByUsername($username, [
                'users.id',
                'user_preferences.show_saves',
            ]);

            // abort if there is no such user or if their preferences don't allow saves
            if (! $user_preferences || ! $user_preferences->show_saves) abort(404);

            // also abort if user is blocked from logged in user
            if ($authId && Block::isBlocked($user_preferences->id)) abort(404);

            $user = (object) ['id' => $user_preferences->id];
        }

        $user->username = $username;
        $user->show_saves = 1;

        return Inertia::render('Shouts', [
            'shouts' => Inertia::scroll(Shout::getSavedShouts($user->id)->paginate(10)),
            'user' => $user,
            'page' => 'saved_shouts'
        ]);

    }


    public function store(): array
    {

        $fields = request()->validate([
            'shout_text' => ['required', 'string', 'min:1', 'max:2000'],
            'private_shout' => ['required', 'boolean'],
        ]);

        $shout = Shout::create([
            'user_id' => auth()->id(),
            'private' => $fields['private_shout'],
            'text' => $fields['shout_text'],
        ]);

        return ['id' => $shout->id, 'created_at' => date('Y-m-d H:i:s', time())];
    }

    public function destroy() {

        $field = request()->validate(['shout_id' => ['required', 'integer']]);

        Shout::whereKey($field['shout_id'])
            ->where('user_id', auth()->id())
            ->delete();
    }



}
