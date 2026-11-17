<?php

use App\Http\Controllers\CommentController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\TreeController;
use App\Http\Controllers\TreeItemController;
use App\Http\Controllers\UserPreferenceController;
use App\Models\User;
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
    Route::post('/getUsernameAndRelationships', [User::class, 'getUsernameAndRelationships'])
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
    Route::post('/shout/makePublic', [ShoutController::class, 'makePublic'])
        ->middleware('auth', 'verified');
    Route::post('/shout/makePrivate', [ShoutController::class, 'makePrivate'])
        ->middleware('auth', 'verified');
    Route::post('/shout/{shout_id}/comment', [CommentController::class, 'create'])
        ->middleware('auth', 'verified');
    Route::post('/comment/delete/{comment_id}', [CommentController::class, 'destroy'])
        ->middleware('auth', 'verified');

    // user profile and preferences
    Route::put('/update_profile_text', [UserProfileController::class, 'update'])
        ->middleware('auth', 'verified');
    Route::put('/update_user_preferences/{preference}', [UserPreferenceController::class, 'update'])
        ->middleware('auth', 'verified');
    Route::post('/get_user_preferences', [UserPreferenceController::class, 'show'])
        ->middleware('auth', 'verified');
    Route::post('/upload_profile_picture', [UserProfileController::class, 'upload_profile_picture'])
        ->middleware('auth', 'verified');

    // notifications
    Route::get('notifications/all', [NotificationsController::class, 'getAllNotifications'])
        ->middleware('auth', 'verified');
    Route::get('notifications/unread', [NotificationsController::class, 'getUnreadNotifications'])
        ->middleware('auth', 'verified');
    Route::get('notifications/first_unread', [NotificationsController::class, 'getFirstUnreadNotification'])
        ->middleware('auth', 'verified');
    Route::post('/notifications/markAsUnread', [NotificationsController::class, 'markAsUnread'])
        ->middleware('auth', 'verified');

    // messages
    Route::get('messages/retrieve/{friend_id}', [MessageController::class, 'retrieve'])
        ->middleware('auth', 'verified');
    Route::post('messages/send', [MessageController::class, 'send'])
        ->middleware('auth', 'verified');

    // trees
    Route::post('trees/create', [TreeController::class, 'create'])
        ->middleware('auth', 'verified');
    Route::post('trees/update', [TreeController::class, 'update'])
        ->middleware('auth', 'verified');
    Route::post('trees/delete', [TreeController::class, 'destroy'])
        ->middleware('auth', 'verified');
    Route::post('trees/add_item', [TreeItemController::class, 'create'])
        ->middleware('auth', 'verified');
    Route::post('trees/edit_item/{tree_item_id}', [TreeItemController::class, 'editTreeItem'])
        ->middleware('auth', 'verified');

    // groups
    Route::post('groups/add', [GroupController::class, 'create'])
        ->middleware('auth', 'verified');
    Route::get('groups/joinPublicGroup/{group_id}', [GroupController::class, 'joinPublicGroup'])
        ->middleware('auth', 'verified');
    Route::post('groups/acceptInviteToJoinGroup', [GroupController::class, 'acceptInviteToJoinGroup'])
        ->middleware('auth', 'verified');
    Route::post('groups/removeMember/', [GroupController::class, 'removeMember'])
        ->middleware('auth', 'verified');
    Route::post('groups/changeMemberRole/', [GroupController::class, 'changeMemberRole'])
        ->middleware('auth', 'verified');
    Route::post('groups/getFriendsToInvite/', [GroupController::class, 'getFriendsToInvite'])
        ->middleware('auth', 'verified');
    Route::post('groups/inviteFriend/', [GroupController::class, 'inviteFriend'])
        ->middleware('auth', 'verified');
    Route::get('groups/deleteInvite/{group_invites_id}', [GroupController::class, 'deleteInvite'])
        ->middleware('auth', 'verified');
    Route::post('groups/leave/{group_id}', [GroupController::class, 'leave'])
        ->middleware('auth', 'verified');
    Route::post('groups/deleteGroup', [GroupController::class, 'deleteGroup'])
        ->middleware('auth', 'verified');


});

// shouts
Route::post('/shouts/users', [ShoutController::class, 'getUsers']);
Route::post('/shout/{shout_id}/get_comments', [CommentController::class, 'getComments']);

// groups
Route::post('/groups/search', [GroupController::class, 'searchGroups']);
Route::get('/groups/getMembers/{group_id}', [GroupController::class, 'getMembers']);

// trees
Route::get('trees/get_items/{tree_id}', [TreeItemController::class, 'getTreeItems']);
Route::get('trees/get_item/{tree_item_id}', [TreeItemController::class, 'getTreeItem']);