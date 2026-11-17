<script setup>

import { Head, Link } from '@inertiajs/vue3'
import Layout from '@/Components/Layout.vue'
import UserNavigation from '@/Components/UserNavigation.vue'
import User from '@/Components/User.vue'
import { usePage } from '@inertiajs/vue3'
import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime.js'

import { useUserStore } from '@/Stores/User.js'
import { useProfileStore } from '@/Stores/Profile.js'

import { onMounted, onUnmounted } from 'vue'

dayjs.extend(relativeTime)

const auth = usePage().props.auth

const profileStore = useProfileStore()
const userStore = useUserStore()

const props = defineProps({
    user: {
        type: Object,
        required: true
    },
    relationships: {
        type: Object,
        nullable: true
    },
    friends: {
        type: Array,
        required: true
    },
    friend_requests_received: {
        type: Array,
        required: true
    },
    friend_requests_sent: {
        type: Array,
        required: true
    },
    followers: {
        type: Array,
        required: true
    },
    following: {
        type: Array,
        required: true
    },
    blocked: {
        type: Array,
        required: true
    },
})

// console.log('props.user ' + JSON.stringify(props.user))
// console.log('props.relationships ' + JSON.stringify(props.relationships))

userStore.user = props.user
userStore.own_page = props.user.id === auth?.user?.id
profileStore.relationships = props.relationships
profileStore.friends = props.friends
profileStore.friend_requests_received = props.friend_requests_received
profileStore.friend_requests_sent = props.friend_requests_sent
profileStore.followers = props.followers
profileStore.following = props.following
profileStore.blocked = props.blocked

userStore.populateUserRelationshipData()

onMounted(() => {

    if (! auth.user) return

    Echo.private(`users.${auth.user.id}`)
        .listen('.friend-request-received', (e) => {
            profileStore.sentReceivedFriendRequest(e.friend_request_user_id, 'received')
        })
        .listen('.friend-request-sent', (e) => {
            profileStore.sentReceivedFriendRequest(e.friend_request_user_id, 'sent')
        })
        .listen('.friend-request-cancelled', (e) => {
            profileStore.friendRequestCancelled(e.friend_request_cancelled_user_id)
        })
        .listen('.friend-request-accepted', (e) => {
            profileStore.friendRequestApproved(e.friend_request_accepted_user_id)
        })
        .listen('.unfriended', (e) => {
            profileStore.unfriended(e.unfriended_user_id)
        })
        .listen('.followed', (e) => {
            profileStore.followed(e.followed_user_id)
        })
        .listen('.unfollowed', (e) => {
            profileStore.unfollowed(e.unfollowed_user_id)
        })
        .listen('.blocked', (e) => {
            profileStore.block(e.blocker_user_id, null, true)
        })
})

onUnmounted(() => {
    if (! auth.user) return
    Echo.leave(`users.${auth.user.id}`)
})

</script>

<template>

    <Layout title="mediaSocial | Profile">
        <!--
        <pre>
            userStore.user: {{ userStore.user }}

            friends: {{ profileStore.friends }}

            friend_requests_received: {{ profileStore.friend_requests_received }}

            friend_requests_sent: {{ profileStore.friend_requests_sent }}

            followers: {{ profileStore.followers }}

            following: {{ profileStore.following }}

            blocked: {{ profileStore.blocked }}

        </pre>
        -->

        <UserNavigation
            :user="userStore.user"
            page="profile"
            @unfriend="profileStore.unfriend(userStore.user.id)"
            @approve-friend-request="profileStore.approveFriendRequest(userStore.user.id, userStore.user.username, $event)"
            @cancel-friend-request="profileStore.cancelFriendRequest(userStore.user.id, userStore.user.username, $event)"
            @send-friend-request="profileStore.sendFriendRequest(userStore.user.id, userStore.user.username, userStore.user.follower, userStore.user.following)"
            @follow="profileStore.follow(userStore.user.id, userStore.user.username, userStore.user.relationship)"
            @unfollow="profileStore.unfollow(userStore.user.id)"
            @block="profileStore.block(userStore.user.id, userStore.user.username)"
            @blocked="profileStore.block(userStore.user.id, userStore.user.username, true)"
        />

        <div>{{ user.id === auth.user?.id ? 'You have ' : user.username + ' has ' }} been a member for {{ dayjs(user.created_at).toNow(true) }}</div>

        <div v-if="user.email" class="mb-6 mt-2">{{ user.email }}</div>

        <!-- Friends list -->
        <div
            v-if="profileStore.friends.length"
            class="mt-3 text-lg border border-black rounded p-1 w-1/3 bg-gray-200"
        >
            {{ user.id === auth.user?.id ? 'Your' : user.username + '\'s' }} friends:
            <div
                v-for="friend in profileStore.friends"
                class="text-base"
                :dusk="'friend_' + friend.id"
            >
                <User
                    v-if="friend.relationship !== 'blocked'"
                    :user="friend"
                    profile_list="friend"
                    @unfriend="profileStore.unfriend(friend.id)"
                    @approve-friend-request="profileStore.approveFriendRequest(friend.id, friend.username, $event)"
                    @cancel-friend-request="profileStore.cancelFriendRequest(friend.id, friend.username, $event)"
                    @send-friend-request="profileStore.sendFriendRequest(friend.id, friend.username, friend.follower, friend.following)"
                    @follow="profileStore.follow(friend.id, friend.username, friend.relationship)"
                    @unfollow="profileStore.unfollow(friend.id)"
                    @block="profileStore.block(friend.id, friend.username)"
                    @blocked="profileStore.block(friend.id, friend.username, true)"
                />
            </div>
        </div>

        <!-- Friend requests received - only for people looking at their own profile -->
        <div v-if="profileStore.friend_requests_received.length" class="mt-3 text-lg border border-black rounded p-1 w-1/3 bg-gray-200">
            Friend requests received:
            <div
                v-for="friend_request_received in profileStore.friend_requests_received"
                class="text-base"
                :dusk="'friend_request_received_' + friend_request_received.id"
            >
                <User
                    v-if="friend_request_received.relationship !== 'blocked'"
                    :user="friend_request_received"
                    profile_list="friend_request_received"
                    @approve-friend-request="profileStore.approveFriendRequest(friend_request_received.id, friend_request_received.username, $event)"
                    @follow="profileStore.follow(friend_request_received.id, friend_request_received.username, friend_request_received.relationship)"
                    @unfollow="profileStore.unfollow(friend_request_received.id)"
                    @block="profileStore.block(friend_request_received.id, friend_request_received.username)"
                    @blocked="profileStore.block(friend_request_received.id, friend_request_received.username, true)"
                />
            </div>
        </div>

        <!-- Friend requests sent - only for people looking at their own profile -->
        <div v-if="profileStore.friend_requests_sent.length" class="mt-3 text-lg border border-black rounded p-1 w-1/3 bg-gray-200">
            Friend requests you have sent:
            <div
                v-for="friend_request_sent in profileStore.friend_requests_sent"
                class="text-base"
                :dusk="'friend_request_sent_' + friend_request_sent.id"
            >
                <User
                    v-if="friend_request_sent.relationship !== 'blocked'"
                    :user="friend_request_sent"
                    profile_list="friend_request_sent"
                    @cancel-friend-request="profileStore.cancelFriendRequest(friend_request_sent.id, friend_request_sent.username, $event)"
                    @follow="profileStore.follow(friend_request_sent.id, friend_request_sent.username, friend_request_sent.relationship)"
                    @unfollow="profileStore.unfollow(friend_request_sent.id)"
                    @block="profileStore.block(friend_request_sent.id, friend_request_sent.username)"
                    @blocked="profileStore.block(friend_request_sent.id, friend_request_sent.username, true)"
                />
            </div>
        </div>

        <!-- Followers -->
        <div v-if="profileStore.followers.length" class="mt-3 text-lg border border-black rounded p-1 w-1/3 bg-gray-200">
            People following {{ user.id === auth.user?.id ? 'you' : user.username }}:
            <div
                v-for="follower in profileStore.followers"
                class="text-base"
                :dusk="'follower_' + follower.id"
            >
                <User
                    v-if="follower.relationship !== 'blocked'"
                    :user="follower"
                    profile_list="follower"
                    @unfriend="profileStore.unfriend(follower.id)"
                    @send-friend-request="profileStore.sendFriendRequest(follower.id, follower.username, follower.follower, follower.following)"
                    @approve-friend-request="profileStore.approveFriendRequest(follower.id, follower.username, $event)"
                    @cancel-friend-request="profileStore.cancelFriendRequest(follower.id, follower.username, $event)"
                    @follow="profileStore.follow(follower.id, follower.username, follower.relationship)"
                    @unfollow="profileStore.unfollow(follower.id)"
                    @block="profileStore.block(follower.id, follower.username)"
                    @blocked="profileStore.block(follower.id, follower.username, true)"
                />
            </div>
        </div>

        <!-- Following -->
        <div v-if="profileStore.following.length" class="mt-3 text-lg border border-black rounded p-1 w-1/3 bg-gray-200">
            People {{ user.id === auth.user?.id ? 'you are' : user.username + ' is' }} following:
            <div
                v-for="follows in profileStore.following"
                class="text-base"
                :dusk="'following_' + follows.id"
            >
                <User
                    v-if="follows.relationship !== 'blocked'"
                    :user="follows"
                    profile_list="following"
                    @unfriend="profileStore.unfriend(follows.id)"
                    @send-friend-request="profileStore.sendFriendRequest(follows.id, follows.username, follows.follower, follows.following)"
                    @approve-friend-request="profileStore.approveFriendRequest(follows.id, follows.username, $event)"
                    @cancel-friend-request="profileStore.cancelFriendRequest(follows.id, follows.username, $event)"
                    @follow="profileStore.follow(follows.id, follows.username, follows.relationship)"
                    @unfollow="profileStore.unfollow(follows.id)"
                    @block="profileStore.block(follows.id, follows.username)"
                    @blocked="profileStore.block(follows.id, follows.username, true)"
                />
            </div>
        </div>

        <!-- blocked will be empty unless the user is looking at their own profile -->
        <div v-if="profileStore.blocked.length" class="mt-3 text-lg border border-black rounded p-1 w-1/3 bg-gray-200">
            People you have blocked:
            <div
                v-for="block in profileStore.blocked"
                class="text-base"
                :dusk="'blocked_' + block.id"
            >
                <User
                    :user="block"
                    profile_list="blocked"
                    :no_link="true"
                    @unblock="profileStore.blocked = profileStore.blocked.filter(item => item.id !== block.id)"
                    @blocked="profileStore.blocked = profileStore.blocked.filter(item => item.id !== block.id)"
                />
            </div>
        </div>


        <!-- Profile text -->
        <div
            v-linkify:options="{ target: '_blank' }"
            v-if="user.text"
            id="profile_text"
            class="whitespace-pre-wrap m-8 bg-gray-500 text-white p-2 rounded w-fit"
        >
            {{ user.text }}
        </div>
    </Layout>

    <Head title="mediaSocial | Profile" />
</template>

<style scoped>
#profile_text :deep(a) {
    text-decoration: underline;
    color: blue;
}
</style>