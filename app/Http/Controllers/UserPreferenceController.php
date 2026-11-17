<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserPreference;
use Illuminate\Http\Request;

class UserPreferenceController extends Controller
{

    private array $fields = [
        'user_preferences.shouts_privacy_default',
        'user_preferences.show_email',
        'user_preferences.show_profile',
        'user_preferences.show_friends',
        'user_preferences.show_followers',
        'user_preferences.show_following',
        'user_preferences.show_saves',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show()
    {
        $params = request()->validate([
            'preferences' => ['required', 'array'],
            'username' => ['nullable', 'string', 'min:3', 'max:32'],
            ]);

        // check that there are no incorrect field names in the array
        foreach($params['preferences'] as $preference) {
            if (! in_array($preference, $this->fields)) return;
        }

        if (empty($params['username'])) $params['username'] = auth()->user()->username;

        // dd($params['username']);

        // echo $params['username'];
        // dd($params['preferences']);

        return User::getUserFieldsByUsername($params['username'], $params['preferences']);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(UserPreference $userPreference)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(string $preference) : void
    {
        // check that the preference matches a field
        if (! in_array($preference, $this->fields)) return;

        $field = request()->validate(['value' => ['required', 'integer', 'min:0', 'max:2']]);

        // extra check to see that these fields are 0 or 1
        if (in_array($preference, [
            'user_preferences.shouts_privacy_default',
            'user_preferences.show_profile',
            'user_preferences.show_followers',
            'user_preferences.show_following'
            ]) && $field['value'] > 1) {
            return;
        }

        UserPreference::where('user_id', auth()->id())
            ->update([$preference => $field['value']]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(UserPreference $userPreference)
    {
        //
    }
}
