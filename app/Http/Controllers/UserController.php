<?php

namespace App\Http\Controllers;

use App\Models\Save;
use App\Models\Shout;
use App\Models\UserPreference;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Events\Registered;
use App\Models\User;
use App\Rules\NoAtSymbolRule;
use Inertia\Inertia;

class UserController extends Controller
{
    // for main profile page
    public function show(string $username) {
        // if user is looking at their own profile
        if (auth()->user() && $username === auth()->user()->username) {
            $user_extra = User::getUserFieldsByUsername($username, ['user_profiles.text']);

            $user = [
                'id' => auth()->id(),
                'username' => $username,
                'email' => auth()->user()->email,
                'text' => $user_extra['text'],
                'created_at' => auth()->user()->created_at,
                'show_saves' => 1
            ];

            $friendsFollowersAndFollowing = User::getUserFriendsFollowersAndFollowing(auth()->id(), true, true, true);
        }

        else {
            // get the privacy preferences of the user whose page we are looking at
            $user_data = User::getUserFieldsByUsername($username, [
                'users.id',
                'users.created_at',
                'user_preferences.show_email',
                'user_preferences.show_profile',
                'user_preferences.show_friends',
                'user_preferences.show_followers',
                'user_preferences.show_following',
                'user_preferences.show_saves',
            ]);

            // can't find user, so redirect to shouts
            if (! $user_data) abort(404);

            // see if they are blocked or friends
            $relationships = User::getUserRelationships($user_data['id']);


            // abort 404 if blocked
            if ($relationships->blocked) abort(404);

            $fields = ['users.created_at'];

            $show_friends = false;

            // work out what data to get according to their privacy settings and whether they are a friend
            if (($user_data->show_email === 1 && $relationships->friends) || $user_data->show_email === 2) $fields[] = 'users.email';
            if (($user_data->show_profile === 0 && $relationships->friends) || $user_data->show_profile === 1) $fields[] = 'user_profiles.text';
            if (($user_data->show_friends === 1 && $relationships->friends) || $user_data->show_friends === 2) $show_friends = true;

            $user_extra = User::getUserFieldsByUsername($username, [...$fields]);

            $user = [
                'id' => $user_data['id'],
                'username' => $username,
                'email' => $user_extra['email'] ?? null,
                'text' => $user_extra['text'] ?? null,
                'created_at' => $user_extra['created_at'],
                'show_saves' => $user_data->show_saves
            ];

            // get a list of the user's friends, followers and people they are following
            $friendsFollowersAndFollowing = User::getUserFriendsFollowersAndFollowing(
                $user['id'],
                $show_friends,
                $user_data->show_followers === 1,
                $user_data->show_following === 1
            );

        }




        // dd($friendsFollowersAndFollowing);

        unset($user_data);

        // split the data between six arrays before sending it to the view
        $friends = $friend_requests_received = $friend_requests_sent = $followers = $following = $blocked = [];


        foreach ($friendsFollowersAndFollowing as $connection) {
            switch ($connection->order_type) {
                case 1 :
                    unset($connection->order_type, $connection->is_friends);
                    $friends[] = $connection;
                    break;
                case 2 :
                    unset($connection->order_type);
                    $friend_requests_sent[] = $connection;
                    break;
                case 3 :
                    unset($connection->order_type);
                    $friend_requests_received[] = $connection;
                    break;
                case 4 :
                    unset($connection->order_type);
                    $followers[] = $connection;
                    break;
                case 5 :
                    unset($connection->order_type);
                    $following[] = $connection;
                    break;
                case 6 :
                    unset($connection->order_type);
                    $blocked[] = $connection;
                    break;
            }
        }

        unset($friends['order_type']);

        // dd($blocked);

        return Inertia::render('Profile', [
            'user' => $user,
            'relationships' => $relationships ?? null,
            'friends' => $friends,
            'friend_requests_received' => $friend_requests_received,
            'friend_requests_sent' => $friend_requests_sent,
            'followers' => $followers,
            'following' => $following,
            'blocked' => $blocked,
        ]);
    }

    // for the edit profile page
    public function edit() {

        return Inertia::render('Auth/EditProfile', [
            'user' => User::getUserFieldsByUsername(
                auth()->user()->username, [
                    'user_profiles.text',
                    'user_preferences.shouts_privacy_default',
                    'user_preferences.show_email',
                    'user_preferences.show_profile',
                    'user_preferences.show_friends',
                    'user_preferences.show_followers',
                    'user_preferences.show_following',
                    'user_preferences.show_saves',
                ])
        ]);
    }

    // api to save a newly registered user
    public function store() {

        $fields = request()->validate([
            'username' => ['required', 'string', 'min:3', 'max:32', 'unique:App\Models\User,username', new NoAtSymbolRule],
            'email' => ['required', 'email', 'min:6', 'max:96', 'unique:App\Models\User,email'],
            'password' => ['required', 'min:8', 'max:32'],
            'password_confirmation' => ['required', 'min:8', 'max:32', 'same:password']
        ]);

        $user = User::create([
            'username' => $fields['username'],
            'email' => $fields['email'],
            'password' => Hash::make($fields['password']),
        ]);

        UserPreference::create([
            'user_id' => $user->id,
            'shouts_privacy_default' => 0,
            'show_email' => 0,
            'show_profile' => 0,
            'show_friends' => 1,
            'show_followers' => 1,
            'show_following' => 1,
        ]);

        event(new Registered($user));

        auth()->login($user);

        return redirect('/verify_email');
    }


    // user can login with either username or email address
    public function login() {

        $attributes = request()->validate([
            'username' => ['required_without:email', 'nullable', 'string', 'min:3', 'max:32', new NoAtSymbolRule],
            'email' => ['required_without:username', 'nullable', 'email', 'min:6', 'max:96'],
            'password' => ['required', 'string', 'min:8', 'max:32'],
            'remember' => ['required', 'boolean'],
        ]);

        $pass = ['password' => $attributes['password']];
        $attributes = $attributes['username'] ? [...$pass, 'username' => $attributes['username']] : [...$pass, 'email' => $attributes['email']];

        if (! Auth::attempt($attributes, request('remember'))) {
            return back()->withErrors(['authentication' => 'Incorrect email or password'])->withInput();
          }

        session()->regenerate();

        return redirect('/');
    }


    public function logout() {

        auth()->logout();
        return redirect('/');
    }

    // update user fields
    public function update() {

        // validate
        // - they need to supply a password if they are going to change the username or email address
        // - they need to supply password, new_password and new_password_confirmation if they are going to change their password
        $fields = request()->validate([
            'username' => ['required', 'string', 'min:3', 'max:32', Rule::unique('users')->ignore(auth()->user()->id), new NoAtSymbolRule],
            'email' => ['required', 'email', 'min:6', 'max:96', Rule::unique('users')->ignore(auth()->user()->id)],
            'password' => ['required', 'min:8', 'max:32'],
            'new_password' => ['required_with:new_password_confirmation', 'nullable', 'min:8', 'max:32'],
            'new_password_confirmation' => ['required_with:new_password', 'nullable', 'min:8', 'max:32', 'same:new_password']
        ]);

        // check that the password is correct and return back with custom error if not
        if (! $this->authenticate($fields['password'])) {
            return back()->withErrors(['password' => 'Incorrect password'])->withInput();
        }

        // update the username and email, and new password if necessary
        $user = User::find(auth()->user()->id);
        $user->username = $fields['username'];
        $user->email = $fields['email'];
        if (isset($fields['new_password']) && $fields['new_password_confirmation']) {
            $user->password = Hash::make($fields['new_password']);
        }
        $user->save();

        return redirect('/');
    }


    public function destroy() {

        // validate
        $fields = request()->validate([
            'password' => ['required', 'string', 'min:8', 'max:32']
        ]);

        // check that the password is correct and return back with error if not
        if (! $this->authenticate($fields['password'])) {
            return back()->withErrors(['password' => 'Incorrect password'])->withInput();
        }

        // deleting the user will run a 'cascade on delete' on the database,
        // deleting all their saved shouts and comments
        // before we do this we need to decrement the saves_count and comments_count on all the affected shout rows
        $saves = Save::where('user_id', auth()->id())->get('shout_id');

        foreach ($saves as $save) {
            Shout::whereKey($save->shout_id)
                ->decrement('saves_count');
        }


        // get the number of comments that will be deleted for each shout
        $comments = DB::select("
            WITH RECURSIVE comment_tree AS (
                SELECT id, shout_id
                FROM comments
                WHERE user_id = ?
        
                UNION
        
                SELECT c.id, c.shout_id
                FROM comments c
                INNER JOIN comment_tree ct ON c.comment_id = ct.id
            )
            SELECT shout_id, COUNT(DISTINCT id) AS deleted_count
            FROM comment_tree
            GROUP BY shout_id
        ", [auth()->id()]);

        // make an array with shout_id as the key and amount of comments to delete as the value
        $commentCounts = collect($comments)
            ->mapWithKeys(fn ($row) => [
                $row->shout_id => (int) $row->deleted_count
            ])
            ->toArray();

        // update the comments_count for the shouts before deleting the user:
        foreach ($commentCounts as $shout_id => $deleted_comments_count) {
            Shout::where('id', $shout_id)
                ->decrement('comments_count', $deleted_comments_count);
        }


        User::destroy(auth()->id());
        auth()->logout();

        return redirect('/');
    }


    private function authenticate($password) {

        $auth = [
            'email' => auth()->user()->email,
            'password' => $password
        ];

        // check that the password is correct and return back with custom error if not
        if (! auth()->attempt($auth)) return false;

        return true;
    }

}
