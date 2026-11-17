<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\GroupAdmin;
use App\Models\GroupUser;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class GroupPolicy
{
    /**
     * Determine whether the user can view any models.
     */

/*
    public function viewAny(User $user): bool
    {
        //
    }
*/

    // check that the user's role in the group is what they say it is
    public function verifyGroupRole(User $user, Group $group, string $role): bool
    {

        // check that the user is in the group they want to invite friends to
        switch ($role) {
            case 'owner':
                $exists = Group::where('id', $group->id)
                    ->where('owner_id', $user->id)
                    ->exists();
                break;
            case 'admin':
                $exists = GroupAdmin::where('group_id', $group->id)
                    ->where('user_id', $user->id)
                    ->exists();
                break;
            case 'subscriber':
                $exists = GroupUser::where('group_id', $group->id)
                    ->where('user_id', $user->id)
                    ->exists();
                break;
            default:
                $exists = false;
        }

        return (int) $exists;

    }



}
