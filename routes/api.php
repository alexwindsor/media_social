<?php

use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\UserPreferenceController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\ShoutController;
use App\Http\Controllers\SaveController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\BlockController;

Route::middleware(['auth:sanctum'])->group(function () {
    // user relationships
    // friends
    Route::post('/user/send_friend_request', [FriendController::class, 'sendFriendRequest'])
        ->middleware('auth', 'verified');
    Route::post('/user/unfriend', [FriendController::class, 'unFriend'])
        ->middleware('auth', 'verified');
    Route::post('/user/approve_friend_request', [FriendController::class, 'approveFriendRequest'])
        ->middleware('auth', 'verified');
    Route::post('/user/cancel_friend_request', [FriendController::class, 'cancelFriendRequest'])
        ->middleware('auth', 'verified');


    // following
    Route::post('/user/follow', [FollowController::class, 'create'])
        ->middleware('auth', 'verified');
    Route::post('/user/unfollow', [FollowController::class, 'destroy'])
        ->middleware('auth', 'verified');


    // blocking
    Route::post('/user/block', [BlockController::class, 'create'])
        ->middleware('auth', 'verified');
    Route::post('/user/unblock', [BlockController::class, 'destroy'])
        ->middleware('auth', 'verified');


    // shouts
    Route::post('/shout', [ShoutController::class, 'store'])
        ->middleware('auth', 'verified');
    Route::delete('/shout', [ShoutController::class, 'destroy'])
        ->middleware('auth', 'verified');
    Route::post('/shout/save', [SaveController::class, 'store'])
        ->middleware('auth', 'verified');
    Route::post('/shout/unsave', [SaveController::class, 'destroy'])
        ->middleware('auth', 'verified');

    // user profile and preferences
    Route::put('/update_profile_text', [UserProfileController::class, 'update'])
        ->middleware('auth', 'verified');
    Route::put('/update_user_preferences/{preference}', [UserPreferenceController::class, 'update'])
        ->middleware('auth', 'verified');
    Route::post('/get_user_preferences', [UserPreferenceController::class, 'show'])
        ->middleware('auth', 'verified');

    // notifications
    Route::get('notifications', [NotificationsController::class, 'getUnreadNotifications'])
        ->middleware('auth', 'verified');
    Route::post('/notifications/markAsUnread', [NotificationsController::class, 'markAsUnread'])
        ->middleware('auth', 'verified');

});

// shouts
Route::post('/shouts/users', [ShoutController::class, 'getUsers']);