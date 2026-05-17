<?php

use App\Http\Controllers\ShoutController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;


// shouts
Route::get('/', [ShoutController::class, 'index'])
    ->name('shouts');

Route::get('/shouts', [ShoutController::class, 'feed'])
    ->name('feed')
    ->middleware('auth');

require __DIR__ . '/auth.php';

Route::get('/user/{user_name}', [UserController::class, 'show']);
Route::get('/user/{user_name}/shouts/', [ShoutController::class, 'show']);
Route::get('/user/{user_name}/saved_shouts/', [ShoutController::class, 'savedShouts']);



/*
--------------------------------
feed pages:
========

/
- public shouts from everyone
- private shouts from friends and yourself

/shouts
public and private shouts from friends and yourself

/user/{username}/shouts
if {username} is a friend, then all public and private shouts from that user, otherwise just the public shouts


*/

/*
--------------------------------
To Do
========

- {user}/saved_shouts page
- fix user box relationships
- notifications
- new tests - vue tests?
- css overhaul
- recursive comments
...
- groups
- portfolio

*/

/*
--------------------------------
Actions:
========
    send friend request
    approve friend request
    cancel friend request
    unfriend
    follow
    unfollow
    block
    unblock
============================

forbidden:

Any of these when blocked:
    send friend request
    approve friend request
    cancel friend request
    unfriend
    follow
    unfollow
    block

Any of these (all actions) when user is yourself:
    send friend request
    approve friend request
    cancel friend request *
    unfriend
    follow
    unfollow
    block
    unblock

Any of these to a friend:
    send friend request
    approve friend request
    cancel friend request
    follow?

Someone you have sent a friend request to:
    send friend request
    approve friend request

Someone you are following:
    follow

Someone you have not blocked:
    unblock (refresh)

* inconsequential

*/

