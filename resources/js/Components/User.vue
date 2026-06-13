<script setup>

import { computed, ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { useRelationships } from '@/Composables/Relationships.js'
import { useProfileStore } from '@/Stores/Profile.js'

const profileStore = useProfileStore()

const auth = usePage().props.auth
const {
    unfriend,
    sendFriendRequest,
    approveFriendRequest,
    cancelFriendRequest,
    follow,
    unfollow,
    block,
    unblock
} = useRelationships()

const props = defineProps({
    user: {
        type: Object,
        required: true
    },
    no_link: {
        type: Boolean,
        default: false
    }
})



const blocked = computed(() => {
    return profileStore.blocked ? profileStore.blocked.some(user => user.id === props.user.id) : false
})

const emit = defineEmits([
    'unfriend',
    'sendFriendRequest',
    'approveFriendRequest',
    'cancelFriendRequest',
    'follow',
    'unfollow',
    'block',
    'unblock',
    'blocked'
])

const toggle = ref(false)

const handleUnfriend = async (id) => {
    try {
        await unfriend(id)
        emit('unfriend')
    } catch (e) {
        emit('blocked')
    }
}

const handleApproveFriendRequest = async (id) => {
    try {
        let friend_created = await approveFriendRequest(id)
        emit('approveFriendRequest', friend_created.data)
    } catch (e) {
        emit('blocked')
    }
}

const handleSendFriendRequest = async (id) => {
    try {
        await sendFriendRequest(id)
        emit('sendFriendRequest')
    } catch (e) {
        emit('blocked')
    }
}

const handleCancelFriendRequest = async (id) => {
    try {
        let friend_request_cancelled = await cancelFriendRequest(id)
        emit('cancelFriendRequest', friend_request_cancelled.data)
    } catch (e) {
        emit('blocked')
    }
}

const handleFollow = async (id) => {
    try {
        let message = await follow(id)
        if (message.data === 'You cannot follow a friend') {
            emit('approveFriendRequest')
        }
        else {
            emit('follow')
        }
    } catch (e) {
        emit('blocked')
    }
}

const handleUnfollow = async (id) => {
    try {
        await unfollow(id)
        emit('unfollow')
    } catch (e) {
        emit('blocked')
    }
}

const handleBlock = async (id) => {
    try {
        await block(id)
        emit('block')
    } catch (e) {
        emit('blocked')
    }
}

const handleUnblock = async (id) => {
    try {
        await unblock(id)
        emit('unblock')
    } catch (e) {
        emit('blocked')
    }
}

</script>


<template>


    <!--
    <div class="text-xs">
        user in User.vue: {{ user }}
    </div>
    -->

    <span
        v-if="no_link"
        class="underline font-bold"
    >
        {{ user.username }} ({{ user.id }})
    </span>

    <Link
        v-else
        :href="base_url + 'user/' + user.username + '/shouts'"
        class="underline font-bold"
    >
        {{ user.username }} ({{ user.id }})
    </Link>

    <button
        v-if="user.id !== auth?.user?.id && auth?.user?.id"
        @click="toggle = ! toggle"
        class="text-xl font-bold ml-2"
    >
        {{ toggle ? '-' : '+' }}
    </button>

    <div class="text-xs ml-2">
        rel: {{ user.relationship }}, following: {{ user?.following ?? 'not set' }}, follower: {{ user?.follower ?? 'not set' }}
    </div>

    <div v-if="toggle">
        <button
            v-if="user.relationship === 'friend'"
            class="border border-black rounded p-1 m-1 text-xs text-white bg-green-700"
            @click="handleUnfriend(user.id)"
        >
            Unfriend
        </button>

        <button
            v-if="user.relationship === 'friend_request_received'"
            class="border border-black rounded p-1 m-1 text-xs text-white bg-green-700"
            @click="handleApproveFriendRequest(user.id)"
        >
            Accept friend request
        </button>

        <button
            v-if="! ['friend_request_sent', 'friend_request_received', 'friend'].includes(user.relationship) && ! blocked"
            class="border border-black rounded p-1 m-1 text-xs text-white bg-green-700"
            @click="handleSendFriendRequest(user.id)"
        >
            Send friend request
        </button>

        <button
            v-if="user.relationship === 'friend_request_sent'"
            class="border border-black rounded p-1 m-1 text-xs text-white bg-black"
            @click="handleCancelFriendRequest(user.id)"
        >
            Cancel friend request
        </button>

        <button
            v-if="! user.following && (['friend_request_received', 'friend_request_sent', null].includes(user.relationship))"
            class="border border-black rounded p-1 m-1 text-xs text-white bg-green-700"
            @click="handleFollow(user.id)"
        >
            Follow {{ user.follower ? ' back' : '' }}
        </button>

        <button
            v-if="user.following"
            class="border border-black rounded p-1 m-1 text-xs text-white bg-black"
            @click="handleUnfollow(user.id)"
        >
            Unfollow
        </button>

        <button
            v-if="! blocked"
            class="border border-black rounded p-1 m-1 text-xs text-white bg-red-500"
            @click="handleBlock(user.id)"
        >
            BLOCK
        </button>

        <button
            v-if="blocked"
            class="border border-black rounded p-1 m-1 text-xs text-white bg-green-700"
            @click="handleUnblock(user.id)"
        >
            Unblock
        </button>
    </div>

</template>

