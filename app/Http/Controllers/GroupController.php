<?php

namespace App\Http\Controllers;

use App\Events\NotificationCountUpdated;
use App\Models\Group;
use App\Models\GroupAdmin;
use App\Models\GroupInvite;
use App\Models\GroupUser;
use App\Models\Shout;
use App\Models\User;
use App\Notifications\GroupInviteNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class GroupController extends Controller
{

    // returns a list of all groups that the user is an owner of, admin or subscriber to
    public function index(): \Inertia\Response
    {
        return Inertia::render('Groups', [
            'groups' => Group::getGroups(),
            'group_invites' => Group::getGroupInvites()
        ]);

    }

    public function create() {

        $fields = request()->validate([
            'new_group.name' => [
                'required',
                'string',
                'min:3',
                'max:64',
                'regex:/^[A-Za-z0-9 ]+$/',
                'unique:groups,name',
            ],
            'new_group.description' => [
                'required',
                'string',
                'min:3',
                'max:2000'
            ],
            'new_group.private' => ['required', 'boolean'],
        ]);

        $group_name = preg_replace('/\s+/', ' ', $fields['new_group']['name']);

        return Group::create([
            'owner_id' => auth()->id(),
            'name' => $group_name,
            'description' => $fields['new_group']['description'],
            'private' => $fields['new_group']['private'],
        ])->id;
    }

    public function show(string $group_name, Request $request) {

        $group_name = str_replace('_', ' ', $group_name);

        // check the group name is properly formatted
        if (! preg_match('/^[A-Za-z0-9 ]+$/', $group_name)) abort(404);

        if (! auth()->check()) $group = Group::getGroupIfNotLoggedIn($group_name);
        else $group = Group::getGroupIfLoggedIn($group_name);

        if (empty($group?->id)) abort(404);


        $shouts = Group::getShoutsForGroup($group->id)
            ->applySearchFilters($request->input('search_shouts'), $request->input('search_users'))
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Shouts', [
            'shouts' => Inertia::scroll($shouts),
            'page' => 'group',
            'group' => $group
        ]);


        // return Inertia::render('Shouts', [
        //     'shouts' => Inertia::scroll(Group::getShoutsForGroup($group->id)->paginate(10)),
        //     'page' => 'group',
        //     'group' => $group
        // ]);


    }


    public function acceptInviteToJoinGroup(): void
    {
        $fields = request()->validate([
            'invite_id' => ['required', 'integer'],
            'group_id' => ['required', 'integer']
        ]);

        // check to see if the invite exists by deleting it
        $invite_deleted = GroupInvite::where('id', $fields['invite_id'])
            ->where('invited_user_id', auth()->id())
            ->where('group_id', $fields['group_id'])
            ->delete();

        if (! $invite_deleted) abort(403);

        // check that the group exists and create row in group_users if it does
        $joined = DB::table('group_users')->insertUsing(
            ['user_id', 'group_id'],
            DB::table('groups')
                ->selectRaw('? as user_id, id as group_id', [auth()->id()])
                ->where('id', $fields['group_id'])
        );

        if (! $joined) abort(403);

    }



    public function joinPublicGroup(int $group_id): void
    {
        if ($group_id < 1) abort(422);

        $auth_id = auth()->id();

        // check that the group exists and create row in group_users if it does
        $joined = DB::table('group_users')->insertUsing(
            ['user_id', 'group_id'],
            DB::table('groups')
                ->selectRaw('? as user_id, id as group_id', [auth()->id()])
                ->where('id', $group_id)
                ->where('private', 0)
                ->whereNotExists(function ($query) use ($auth_id) {
                    $query->selectRaw('1')
                        ->from('blocks')
                        ->whereRaw('blocks.user_min = LEAST(?, groups.owner_id)', [$auth_id])
                        ->whereRaw('blocks.user_max = GREATEST(?, groups.owner_id)', [$auth_id]);
                })
        );

        if (! $joined) abort(403);
    }

    public function leave(int $group_id): void
    {

        $field = request()->validate([
            'role' => ['required', 'string', 'in:admin,subscriber']
            ]);

        $left = null;

        if ($field['role'] === 'admin') {
            $left = GroupAdmin::where([
                'user_id' => auth()->id(),
                'group_id' => $group_id,
            ])->delete();
        }

        elseif ($field['role'] === 'subscriber') {
            $left = GroupUser::where([
                'user_id' => auth()->id(),
                'group_id' => $group_id,
            ])->delete();
        }

        if (! $left) abort(403);

        // we need to delete the shouts in this group from the user who has left, if it is a private group
        Shout::where('user_id', auth()->id())
            ->where('group_id', $group_id)
            ->whereHas('group', function ($query) {
                $query->where('private', 1);
            })
            ->delete();

    }


    public function searchGroups(): object
    {

        $field = request()->validate([
            'group_name_search' => [
                'required',
                'string',
                'min:3',
                'max:64',
                'regex:/^[A-Za-z0-9 ]+$/'
            ]
        ]);

        $auth_id = auth()->id();

        return Group::where('name', 'like', '%' . $field['group_name_search'] . '%')
            ->where('private', false)
            // exclude groups where the user and owner are blocked
            ->whereNotExists(function ($query) use ($auth_id) {
                $query->selectRaw('1')
                    ->from('blocks')
                    ->whereRaw('blocks.user_min = LEAST(?, groups.owner_id)', [$auth_id])
                    ->whereRaw('blocks.user_max = GREATEST(?, groups.owner_id)', [$auth_id]);
            })
            // exclude groups where the user is the owner
            ->where('owner_id', '<>', $auth_id)
            // exclude groups where the user is an admin
            ->whereNotExists(function ($query) use ($auth_id) {
                $query->selectRaw('1')
                    ->from('group_admins')
                    ->whereColumn('group_admins.group_id', 'groups.id')
                    ->where('group_admins.user_id', $auth_id);
            })
            // exclude groups where the user is a subscriber
            ->whereNotExists(function ($query) use ($auth_id) {
                $query->selectRaw('1')
                    ->from('group_users')
                    ->whereColumn('group_users.group_id', 'groups.id')
                    ->where('group_users.user_id', $auth_id);
            })
            ->get(['id', 'name', 'description']);
    }

    public function getMembers(int $group_id): object
    {
        return Group::query()
            ->getMembersOfGroup($group_id)
            ->toBase()
            ->get();
    }

    public function deleteInvite(int $group_invites_id): void
    {
        if ($group_invites_id < 1) abort(422);

        GroupInvite::where('id', $group_invites_id)
            ->where('invited_user_id', auth()->id())
            ->delete();
    }

    public function removeMember(): void
    {

        $fields = request()->validate([
            'group_id' => ['required', 'integer'],
            'group_role' => ['required', 'string', Rule::in(['admin', 'owner'])],
            'user_id' => ['required', 'integer'],
            'user_role' => ['required', 'string', Rule::in(['subscriber', 'admin'])],
        ]);

        // user_role is the role of the user we are removing, shows which table they can be found in
        $table = match ($fields['user_role']) {
            'subscriber' => 'group_users',
            'admin'      => 'group_admins'
        };
        $query = DB::table("$table as target")
            ->join('groups', 'groups.id', '=', 'target.group_id')
            ->where('target.group_id', $fields['group_id'])
            ->where('target.user_id', $fields['user_id']);

        // group_role is the role of the logged in user who is removing the other user from the group
        if ($fields['group_role'] === 'owner') {
            // if they are 'owner' then their id is found in the group.owner_id field
            $query->where('groups.owner_id', auth()->id());

        } elseif ($fields['group_role'] === 'admin') {
            // if they are admin then they are found in the group_admins table
            $query->join('group_admins', function ($join) {
                $join->on('group_admins.group_id', '=', 'target.group_id')
                    ->where('group_admins.user_id', auth()->id());
            });
        }

        $deleted = $query->delete();
        if ($deleted === 0) abort(403);

        // if the group is a private group then we need to delete all the shouts in the group by the removed user
        Shout::where('user_id', $fields['user_id'])
            ->where('group_id', $fields['group_id'])
            ->whereHas('group', function ($query) {
                $query->where('private', 1);
            })
            ->delete();

    }

    public function getFriendsToInvite()
    {
        $fields = request()->validate([
            'group_id' => ['required', 'integer'],
            'role' => ['required', 'string', Rule::in(['admin', 'owner', 'subscriber'])]
        ]);

        $group = Group::findOrFail($fields['group_id'], ['owner_id']);
        $group->id = $fields['group_id'];

        $this->authorize('verifyGroupRole', [$group, $fields['role']]);

        $auth_id = auth()->id();

        return User::query()
            ->eligibleForGroupInvite($group, $auth_id)
            ->get(['users.id as user_id', 'users.username']);
    }

    public function inviteFriend(): void
    {

        $fields = request()->validate([
            'group_id' => ['required', 'integer'],
            'role' => ['required', 'string', Rule::in(['admin', 'owner', 'subscriber'])],
            'friend_id' => ['required', 'integer']
        ]);

        $group = Group::findOrFail($fields['group_id'], ['owner_id', 'name']);
        $group->id = $fields['group_id'];

        $this->authorize('verifyGroupRole', [$group, $fields['role']]);

        $source = User::query()
            ->eligibleForGroupInvite($group, auth()->id())
            ->whereKey($fields['friend_id'])
            ->selectRaw('? as group_id', [$group->id])
            ->selectRaw('? as user_id', [auth()->id()])
            ->addSelect('users.id as invited_user_id')
            ->toBase();

        $invited = DB::table('group_invites')->insertUsing(
            ['group_id', 'user_id', 'invited_user_id'],
            $source
        );

        if (! $invited) abort(403);

        // send notification to user receiving the group invite
        $recipient = new User();
        $recipient->setAttribute('id', $fields['friend_id']);
        $recipient->exists = true;

        $recipient->notify(new GroupInviteNotification([
            'group_id' => $group->id,
            'group_name' => $group->name
        ]));

        // broadcast the unread notification count increment
        User::where('id', $fields['friend_id'])->increment('notifications_count');
        broadcast(new NotificationCountUpdated($fields['friend_id'], true));

    }

    public function changeMemberRole(): void
    {
        $fields = request()->validate([
            'user_id' => ['required', 'integer'],
            'new_role' => ['required', 'string', Rule::in(['admin', 'subscriber'])],
            'group_id' => ['required', 'integer'],
            'group_role' => ['required', 'string', Rule::in(['admin', 'owner'])],
        ]);

        $group = Group::findOrFail($fields['group_id'], ['owner_id']);
        if (! $group) abort(404);
        $group->id = $fields['group_id'];

        // check that the user who is trying to change another user's role in the group is either an admin or an owner
        $this->authorize('verifyGroupRole', [$group, $fields['group_role']]);

        if ($fields['new_role'] === 'admin') {
            $deleted = GroupUser::where('group_id', $fields['group_id'])
                ->where('user_id', $fields['user_id'])
                ->delete();
            if (! $deleted) abort(404);
            GroupAdmin::create([
                'group_id' => $fields['group_id'],
                'user_id' => $fields['user_id']
            ]);
        }
        elseif ($fields['new_role'] === 'subscriber') {
            $deleted = GroupAdmin::where('group_id', $fields['group_id'])
                ->where('user_id', $fields['user_id'])
                ->delete();
            if (! $deleted) abort(404);
            GroupUser::create([
                'group_id' => $fields['group_id'],
                'user_id' => $fields['user_id']
            ]);
        }



    }

    public function deleteGroup(): void
    {
        $field = request()->validate([
            'group_id' => ['required', 'integer']
        ]);

        $deleted = Group::where('id', $field['group_id'])
            ->where('owner_id', auth()->id())
            ->delete();

        if (! $deleted) abort(403);
    }


}
