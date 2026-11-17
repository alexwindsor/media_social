<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use Ramsey\Uuid\Type\Integer;

class Group extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    // relationships
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shouts(): HasMany
    {
        return $this->hasMany(Shout::class);
    }

    public function admins(): HasMany
    {
        return $this->hasMany(GroupAdmin::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(GroupUser::class);
    }


    // get a list of groups including owner name, and role, ie. whether the logged in user is the owner, admin or subscriber or none
    public function scopeGetGroups(): \Illuminate\Database\Eloquent\Collection|array
    {

        $authId = auth()->id();

        if (! $authId) return [];

        return Group::query()
            ->leftJoin('group_admins', function ($join) use ($authId) {
                $join->on('groups.id', '=', 'group_admins.group_id')
                    ->where('group_admins.user_id', '=', $authId);
            })
            ->leftJoin('group_users', function ($join) use ($authId) {
                $join->on('groups.id', '=', 'group_users.group_id')
                    ->where('group_users.user_id', '=', $authId);
            })
            ->where(function ($query) use ($authId) {
                $query->where('groups.owner_id', $authId)
                    ->orWhereNotNull('group_admins.id')
                    ->orWhereNotNull('group_users.id');
            })
            ->select([
                'groups.id',
                'groups.name',
                'groups.description',
                'groups.private',
            ])
            ->selectRaw("
                    CASE
                        WHEN groups.owner_id = ? THEN 'the owner'
                        WHEN group_admins.id IS NOT NULL THEN 'an admin'
                        WHEN group_users.id IS NOT NULL THEN 'a subscriber'
                    END AS role 
                ", [$authId])
            ->orderBy('groups.name')
            ->get();

    }

    public function scopeGetGroupInvites(): array|\Illuminate\Support\Collection
    {
        if (! auth()->check()) return [];

        return DB::table('group_invites')
            ->join('groups', 'group_invites.group_id', '=', 'groups.id')
            ->join('users', 'group_invites.user_id', '=', 'users.id')
            ->where('group_invites.invited_user_id', auth()->id())
            ->select(
                'group_invites.id',
                'groups.id as group_id',
                'groups.name',
                'groups.description',
                'groups.private',
                'users.username'
            )
            ->get();

    }

    // get all info about a group for users who are not logged in
    public function scopeGetGroupIfNotLoggedIn($query, $group_name) {

        return $query->join('users', 'groups.owner_id', '=', 'users.id')
            ->where('groups.name', $group_name)
            ->where('private', false)
            ->select(
                'groups.id',
                'groups.name',
                'groups.description',
                'groups.private',
                'users.username as owner_username',
                'users.id as owner_id',
                'groups.created_at',
                DB::raw('NULL as role')
            )
            ->first();
    }

    // get all info about a group for users who are logged in,
    // including whether the user is the owner, admin or subscriber to that group
    // it returns null if it is a private group that the user is not entitled to see or if the user is blocked by the owner or vice versa
    public function scopeGetGroupIfLoggedIn($query, String $group_name) {

        $authId = auth()->id();

        return $query->whereNotExists(function ($query) use ($authId) {
            $query->selectRaw('1')
                ->from('blocks')
                ->whereRaw(
                    'blocks.user_min = LEAST(?, groups.owner_id)',
                    [$authId]
                )
                ->whereRaw(
                    'blocks.user_max = GREATEST(?, groups.owner_id)',
                    [$authId]
                );
            })
            ->leftJoin('users', 'groups.owner_id', '=', 'users.id')
            ->leftJoin('group_admins', function ($join) {
                $join->on('groups.id', '=', 'group_admins.group_id')
                    ->where('group_admins.user_id', '=', auth()->id());
            })
            ->leftJoin('group_users', function ($join) {
                $join->on('groups.id', '=', 'group_users.group_id')
                    ->where('group_users.user_id', '=', auth()->id());
            })
            ->where('groups.name', $group_name)
            ->where(function ($query) {
                $query->where('groups.private', false)
                    ->orWhere('groups.owner_id', auth()->id())
                    ->orWhereNotNull('group_admins.user_id')
                    ->orWhereNotNull('group_users.user_id');
            })
            ->select(
                'groups.id',
                'groups.name',
                DB::raw("
            CASE
                WHEN EXISTS (
                    SELECT 1 FROM blocks
                    WHERE blocks.user_min = LEAST(" . (int) auth()->id() . ", groups.owner_id)
                    AND blocks.user_max = GREATEST(" . (int) auth()->id() . ", groups.owner_id)
                )
                THEN NULL
                ELSE groups.owner_id
            END AS owner_id
        "),
                DB::raw('CAST(users.id AS UNSIGNED) as owner_id'),
                'groups.description',
                'groups.private',
                DB::raw("
            CASE
                WHEN EXISTS (
                    SELECT 1 FROM blocks
                    WHERE blocks.user_min = LEAST(" . (int) auth()->id() . ", groups.owner_id)
                    AND blocks.user_max = GREATEST(" . (int) auth()->id() . ", groups.owner_id)
                )
                THEN NULL
                ELSE users.username
            END AS owner_username
        "),
                'groups.created_at',
                DB::raw("
            CASE
                WHEN groups.owner_id = " . (int) auth()->id() . " THEN 'owner'
                WHEN group_admins.user_id IS NOT NULL THEN 'admin'
                WHEN group_users.user_id IS NOT NULL THEN 'subscriber'
                ELSE NULL
            END AS role
        ")
            )
            ->first();
    }


    // get all the shouts for a particular group
    public function scopeGetShoutsForGroup($query, Int $group_id)
    {

        return Shout::leftJoin('saves', function ($join) {
            $join->on('shouts.id', '=', 'saves.shout_id')
                ->where('saves.user_id', auth()->id());
        })
            ->where('shouts.group_id', $group_id)
            ->when(auth()->check(), function ($query) {
                $query->whereNotExists(function ($subquery) {
                    $subquery->select(DB::raw(1))
                        ->from('blocks')
                        ->where(function ($query) {
                            $query->where(function ($query) {
                                $query->where('blocks.user_id', auth()->id())
                                    ->whereColumn('blocks.blocked_user_id', 'shouts.user_id');
                            })
                                ->orWhere(function ($query) {
                                    $query->whereColumn('blocks.user_id', 'shouts.user_id')
                                        ->where('blocks.blocked_user_id', auth()->id());
                                });
                        });
                });
            })
            ->select(
                'shouts.id',
                'shouts.user_id',
                'shouts.private',
                'shouts.text',
                'shouts.saves_count',
                'shouts.comments_count',
                'shouts.created_at',
                DB::raw('CASE WHEN saves.id IS NOT NULL THEN true ELSE false END AS saved')
            )
            ->orderByDesc('shouts.created_at');

    }

    public function scopeGetMembersOfGroup(Builder $query, Int $group_id) : Builder
    {
        $auth_id = auth()->id();

        $group_users = DB::table('group_users')
            ->select('user_id', DB::raw('0 as role'))
            ->where('group_id', $group_id)
            ->unionAll(
                DB::table('group_admins')
                    ->select('user_id', DB::raw('1 as role'))
                    ->where('group_id', $group_id)
            );


        return $query
            ->fromSub($group_users, 'members')
            ->join('users', 'users.id', '=', 'members.user_id')
            ->whereNotExists(function ($query) use ($auth_id) {
                $query->selectRaw('1')
                    ->from('blocks')
                    ->where(function ($query) use ($auth_id) {
                        // Logged-in user has blocked the member
                        $query->where(function ($query) use ($auth_id) {
                            $query->where('blocks.user_id', $auth_id)
                                ->whereColumn('blocks.blocked_user_id', 'users.id');
                        })
                            // Member has blocked the logged-in user
                            ->orWhere(function ($query) use ($auth_id) {
                                $query->where('blocks.blocked_user_id', $auth_id)
                                    ->whereColumn('blocks.user_id', 'users.id');
                            });
                    });
            })
            ->select(
                'users.id as user_id',
                'users.username',
                DB::raw('MAX(members.role) as role')
            )
            ->groupBy('users.id', 'users.username')
            ->orderBy('users.username');

    }


}
