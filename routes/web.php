<?php

// phpinfo();
// die();

use App\Http\Controllers\GroupController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\ShoutController;
use App\Http\Controllers\TreeController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;


// shouts
Route::get('/', [ShoutController::class, 'index'])
    ->name('shouts');

Route::get('/shouts', [ShoutController::class, 'feed'])
    ->name('feed')
    ->middleware('auth', 'verified');

require __DIR__ . '/auth.php';

Route::get('/user/{user_name}', [UserController::class, 'show']);
Route::get('/user/{user_name}/shouts', [ShoutController::class, 'showUserShouts']);
Route::get('/user/{user_name}/saved_shouts', [ShoutController::class, 'savedShouts']);

Route::get('/groups', [GroupController::class, 'index']);
Route::get('/groups/{group_name}', [GroupController::class, 'show']);

Route::get('/notifications', [NotificationsController::class, 'getAllNotifications'])
    ->middleware('auth', 'verified')->name('notifications');

Route::get('/messages', [MessageController::class, 'index'])
    ->middleware('auth', 'verified')->name('messages');
Route::get('/messages/{friend_username}', [MessageController::class, 'index'])
    ->middleware('auth', 'verified')->name('conversation');

Route::get('/user/{username}/trees', [TreeController::class, 'index'])
    ->name('trees');
Route::get('/user/{username}/trees/{slug}', [TreeController::class, 'index'])
    ->name('tree');
Route::get('/user/{username}/trees/{slug}/{tree_item_id}', [TreeController::class, 'index'])
    ->name('tree');

Route::get('/user/{username}/media', function ($username) {
    return Inertia::render('Media', [
        'username' => $username,
    ]);
})->name('media');


/*
--------------------------------
routes:
========

/
/shouts
/user/{username}
/user/{username}/shouts
/user/{username}/saved_shouts *
/user/{username}/portfolio *
/user/{username}/trees *

/notifications
/messages
/edit_profile

* uses UserNavigation


--------------------------------
feed pages:
========

/
public shouts from everyone and private shouts from friends and yourself

/shouts
public and private shouts from friends and yourself

/user/{username}/shouts
if {username} is a friend, then all public and private shouts from that user, otherwise just the public shouts

/user/{username}/saved_shouts
if {username} has their settings to show their saved shouts then the link will appear to that page, and their saved shouts will filter out private shouts that are made by people who you are not friends with

/groups/{group_name}


--------------------------------
To Do
========

- css overhaul
- work out times from locale
- email service, login with google etc...
- tests tests tests
- *** MEDIA (portfolio) ***
- index the database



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





*/

