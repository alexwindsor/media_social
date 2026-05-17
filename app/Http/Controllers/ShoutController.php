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
            'feed' => true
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
    public function show(string $username): \Inertia\Response|\Illuminate\Http\RedirectResponse
    {
        $user = User::where('username', $username)
            ->first(['id', 'username']);

        if (! $user) return redirect()->route('shouts');

        $authId = auth()->id();
        $private = 0;

        // Own page
        if ($authId === $user->id) {
            $private = 1;
        }
        elseif ($authId) {

            if (Friend::isFriendsWith($user->id)) {
                $private = 1;
            }
            elseif (Block::isBlocked($user->id)) {
                return redirect()->route('shouts');
            }
        }

        return Inertia::render('Shouts', [
            'user' => $user,
            'shouts' => Inertia::scroll(
                Shout::getShoutsByUser($user, $authId, $private)
                    ->latest()
                    ->paginate(10)
            )
        ]);
    }



    public function savedShouts(string $username) {

        // first check to see that this user's shouts should be shown to the logged in user

        $user_data = User::getUserFieldsByUsername($username, [
            'users.id',
            'users.created_at',
            'user_preferences.show_email',
            'user_preferences.show_profile',
            'user_preferences.show_friends',
            'user_preferences.show_followers',
            'user_preferences.show_following',
        ]);



        if (! $user) abort(404);

        $authId = auth()->id();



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

        return ['id' => $shout->id, 'created_at' => $shout->created_at];

    }

    public function destroy() {

        $field = request()->validate(['shout_id' => ['required', 'integer']]);

        Shout::whereKey($field['shout_id'])
            ->where('user_id', auth()->id())
            ->delete();
    }



}
