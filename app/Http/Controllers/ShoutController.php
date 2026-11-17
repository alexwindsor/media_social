<?php

namespace App\Http\Controllers;
use App\Models\Group;
use App\Models\Shout;
use App\Models\User;
use App\Models\Friend;
use App\Models\Block;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Illuminate\Http\Request;

class ShoutController extends Controller
{
    // all public shouts for home page
    public function index(Request $request): \Inertia\Response
    {
        $shouts = Shout::getShouts()
            ->applySearchFilters(
                $request->input('search_shouts'),
                $request->input('search_users')
            )
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Shouts', [
            'shouts' => Inertia::scroll($shouts),
        ]);
    }

    // feed - shouts from friends and people being followed
    public function feed(Request $request): \Inertia\Response
    {
        $shouts = Shout::getShoutsFeed()
            ->applySearchFilters(
                $request->input('search_shouts'),
                $request->input('search_users')
            )
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Shouts', [
            'shouts' => Inertia::scroll($shouts),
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
    public function showUserShouts(string $username, Request $request): \Inertia\Response|\Illuminate\Http\RedirectResponse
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

        $shouts = Shout::getShoutsByUser($user->id)
            ->applySearchFilters($request->input('search_shouts'), null)
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Shouts', [
            'shouts' => Inertia::scroll($shouts),
            'user' => $user,
            'page' => 'user_shouts'
        ]);

    }


    // show all the shouts that are saved by a particular user
    public function savedShouts(string $username, Request $request) {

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

        $shouts = Shout::getSavedShouts($user->id)
            ->applySearchFilters($request->input('search_shouts'), $request->input('search_users'))
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Shouts', [
            'shouts' => Inertia::scroll($shouts),
            'user' => $user,
            'page' => 'saved_shouts'
        ]);

    }


    public function store(): array
    {

        $fields = request()->validate([
            'shout_text' => ['required', 'string', 'min:1', 'max:2000'],
            'private_shout' => ['required', 'boolean'],
            'group_id' => ['sometimes', 'nullable', 'integer']
        ]);

        // if the shout is for a group then the private field of the shout will be the same as the private field of the group
        if (!empty($fields['group_id'])) {
            $private = Group::where('id', $fields['group_id'])->value('private');
            $group_id = $fields['group_id'];
        }
        else {
            $private = $fields['private_shout'];
            $group_id = null;
        }

        $shout = Shout::create([
            'user_id' => auth()->id(),
            'private' => $private,
            'text' => $fields['shout_text'],
            'group_id' => $group_id
        ]);

        return ['id' => $shout->id, 'created_at' => date('Y-m-d H:i:s', time())];
    }

    public function makePublic(): void
    {

        $field = request()->validate(['shout_id' => ['required', 'integer']]);

        Shout::whereKey($field['shout_id'])
            ->where('user_id', auth()->id())
            ->update(['private' => false]);
    }

    public function makePrivate(): void
    {

        $field = request()->validate(['shout_id' => ['required', 'integer']]);

        Shout::whereKey($field['shout_id'])
            ->where('user_id', auth()->id())
            ->update(['private' => true]);
    }



    public function destroy() {

        $fields = request()->validate([
            'shout_id' => ['required', 'integer'],
            'group_id' => ['nullable', 'sometimes', 'integer'],
            'group_role' => ['nullable', 'sometimes', 'string', Rule::in(['admin', 'owner', 'subscriber'])]
        ]);

        $deleted = 0;

        if (empty($fields['group_id']) || ! empty($fields['group_id']) && $fields['group_role'] === 'subscriber') {
            $deleted = Shout::whereKey($fields['shout_id'])
                ->where('user_id', auth()->id())
                ->delete();
        }

        elseif (! empty($fields['group_id']) && $fields['group_role'] === 'owner') {
            $deleted = Shout::whereKey($fields['shout_id'])
                ->whereHas('group', function ($query) {
                    $query->where('owner_id', auth()->id());
                })
                ->delete();
        }

        elseif (! empty($fields['group_id']) && $fields['group_role'] === 'admin') {
            $deleted = Shout::whereKey($fields['shout_id'])
                ->whereHas('group.admins', function ($query) {
                    $query->where('user_id', auth()->id());
                })
                ->delete();
        }

        if ($deleted !== 1) abort(403);

    }



}
