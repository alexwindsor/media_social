<script setup>
import { Link, usePage, router } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { ref } from 'vue'
import { useRenderDate } from '@/Composables/RenderDate.js'
import { useGroupsStore } from '@/Stores/Groups.js'
import { useShoutsStore } from '@/Stores/Shouts.js'

import User from '@/Components/User.vue'

const auth = usePage().props.auth
const { renderDate } = useRenderDate()
const groupsStore = useGroupsStore()
const shoutsStore = useShoutsStore()


</script>

<template>

    <div class="bg-black text-white text-2xl w-fit p-3">
        {{ groupsStore.group.name }}
    </div>

    <div>
        {{ groupsStore.group.description }}
    </div>

    <div class="text-sm">
        Created: {{ renderDate(groupsStore.group.created_at) }}
    </div>

    <div class="italic my-2">
        <!-- show the User component for the group owner if the user is not logged in or if the user isn't the owner -->
        <!-- don't show it if owner_id is null because that means that the user and group owner are blocked and it is a public group -->
        <div v-if="auth.user === null || (groupsStore.group.role !== 'owner' && groupsStore.group.owner_id !== null)">
            Created by:

            <User
                :user="{
                    'id': groupsStore.group.owner_id,
                    'username': groupsStore.group.owner_username,
                    'relationship': shoutsStore.users[groupsStore.group.owner_id]?.relationship,
                    'follower': shoutsStore.users[groupsStore.group.owner_id]?.follower,
                    'following': shoutsStore.users[groupsStore.group.owner_id]?.following
                }"
                @unfriend="shoutsStore.handleUnfriend(groupsStore.group.owner_id)"
                @approve-friend-request="shoutsStore.handleApproveFriendRequest(groupsStore.group.owner_id)"
                @send-friend-request="shoutsStore.users[groupsStore.group.owner_id].relationship = 'friend_request_sent'"
                @cancel-friend-request="shoutsStore.users[groupsStore.group.owner_id].relationship = null"
                @follow="shoutsStore.users[groupsStore.group.owner_id].following = true"
                @unfollow="shoutsStore.handleUnfollow(groupsStore.group.owner_id)"
                @block="shoutsStore.handleBlock(groupsStore.group.owner_id)"
                @blocked="shoutsStore.handleBlock(groupsStore.group.owner_id)"
            />
        </div>

        <div
            v-if="groupsStore.group.role === 'admin' || groupsStore.group.role === 'subscriber'"
            class="my-2"
        >
            You are {{ groupsStore.group.role === 'admin' ? 'an' : 'a' }} <b>{{ groupsStore.group.role }}</b> of this <b>{{ groupsStore.group.private ? 'private' : 'public' }}</b> group
        </div>

        <div v-else-if="groupsStore.group.role === 'owner'">
            You are the owner of this {{ groupsStore.group.private ? 'private' : 'public' }} group
        </div>
    </div>

    <button
        class="inline-block border border-black rounded p-2 m-2"
        v-if="auth.user && groupsStore.group.role === null"
        @click="groupsStore.join"
    >
        Join group?
    </button>

    <button
        class="inline-block border border-black rounded p-2 m-2"
        v-if="groupsStore.group.role !== null && groupsStore.group.role !== 'owner'"
        @click="groupsStore.leave"
    >
        Leave group?
    </button>

    <button
        class="block border border-black rounded p-2 m-2"
        @click="groupsStore.show_hide_members"
    >
        {{ groupsStore.show_members_toggle ? 'Hide Members' : 'Show Members' }}
    </button>

    <div v-if="groupsStore.show_members_toggle">

        <div
            v-for="member in groupsStore.members"
            :key="member.user_id"
            class="border border-black rounded p-2 m-2"
        >
            <User
                :user="{
                                'id': member.user_id,
                                'username': member.username,
                                'relationship': shoutsStore.users[member.user_id]?.relationship,
                                'follower': shoutsStore.users[member.user_id]?.follower,
                                'following': shoutsStore.users[member.user_id]?.following
                            }"
                @unfriend="shoutsStore.handleUnfriend(member.user_id)"
                @approve-friend-request="shoutsStore.handleApproveFriendRequest(member.user_id)"
                @send-friend-request="shoutsStore.users[member.user_id].relationship = 'friend_request_sent'"
                @cancel-friend-request="shoutsStore.users[member.user_id].relationship = null"
                @follow="shoutsStore.users[member.user_id].following = true"
                @unfollow="shoutsStore.handleUnfollow(member.user_id)"
                @block="shoutsStore.handleBlock(member.user_id)"
                @blocked="shoutsStore.handleBlock(member.user_id)"
            />
            <div>
                {{ member.role === 1 ? ' - admin' : '' }}
            </div>

            <button
                v-if="['owner', 'admin'].includes(groupsStore.group.role) && member.user_id !== auth.user.id"
                class="bg-red-500 text-white text-xs font-bold rounded py-1 px-2 m-3"
                @click="groupsStore.removeMember(member.user_id)"
            >
                remove {{ member.username }} from group ?
            </button>

            <button
                v-if="
                    ['owner', 'admin'].includes(groupsStore.group.role) &&
                    (member.user_id !== auth.user.id || member.role === 1)"
                class="bg-blue-500 text-white text-xs font-bold rounded py-1 px-2 m-3"
                @click="groupsStore.makeAdminOrSubscriber(member.user_id, member.role)"
            >
                make {{ member.user_id === auth.user.id ? 'yourself' : 'member.username' }} {{ member.role === 1 ? 'a subscriber' : 'an admin' }} ?
            </button>

        </div>

    </div>

    <button
        v-if="groupsStore.group.role === 'owner'"
        class="bg-red-500 text-white rounded p-2 m-2"
        @click="groupsStore.deleteGroup"
    >
        DELETE GROUP
    </button>

    <button
        v-if="groupsStore.group.role"
        class="block border border-black rounded p-2 m-2"
        @click="groupsStore.getFriendsToInvite"
    >
        {{ groupsStore.invite_friends_toggle ? 'close' : 'Invite friends' }}
    </button>

    <div v-if="groupsStore.invite_friends_toggle">
        <div
            v-if="! groupsStore.friends_to_invite.length"
            class="m-3 text-sm"
        >
            No eligible friends found
        </div>

        <div
            v-else
            class="m-3 text-lg"
        >
            Click on a friend to invite them :

            <div
                v-for="friend_to_invite in groupsStore.friends_to_invite"
                class="mt-3"
            >
                <button
                    class="border border-black rounded p-1 m-1"
                    @click="groupsStore.inviteFriend(friend_to_invite.user_id)"
                >
                    {{ friend_to_invite.username }}
                </button>
            </div>
        </div>

    </div>


</template>
