<script setup>

import { usePage } from '@inertiajs/vue3'
import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime'
import User from '@/Components/User.vue'

import { useShoutsStore } from '@/Stores/Shouts.js'

dayjs.extend(relativeTime)

const auth = usePage().props.auth

const shoutsStore = useShoutsStore()

const props = defineProps({
    shout: {
        type: Object,
        required: true
    },
    user: {
        type: Object,
        default: []
    }
})

const shout = props.shout

function deleteShout() {

    if (! confirm('Delete this shout?')) return

    axios.delete('/shout', {
        data: { shout_id: shout.id }
    }).then(() => {
        let index = shoutsStore.shouts.data.findIndex(item => item.id === shout.id)
        if (index !== -1) shoutsStore.shouts.data.splice(index, 1)
    }).catch((e) => {
        console.log('error trying to delete:')
        console.log(e)
    })

}

function saveShout() {

    // un-save the shout
    if (shout.saved) {
        axios.post('/shout/unsave', { shout_id: shout.id }).then(() => {
            shout.saved = false
            shout.saves_count--
        })
    }

    // save the shout
    else if (! shout.saved) {
        axios.post('/shout/save', { shout_id: shout.id }).then(() => {
            shout.saved = true
            shout.saves_count++
        })
    }
}


</script>

<template>

    <div class="border border-black p-1 m-1 bg-gray-200 text-lg">
        <div class="text-xl">

            <span
                v-if="shoutsStore.page === 'user_shouts'"
                class="font-bold text-2xl"
            >
                {{ user.username ?? auth.user?.username }}
            </span>


            <User
                v-else
                :user="{
                    'id': user.id,
                    'username': user.username,
                    'relationship': user.relationship,
                    'follower': user.follower,
                    'following': user.following
                }"
                @unfriend="shoutsStore.handleUnfriend(user.id)"
                @approve-friend-request="shoutsStore.handleApproveFriendRequest(user.id)"
                @send-friend-request="shoutsStore.users[user.id].relationship = 'friend_request_sent'"
                @cancel-friend-request="shoutsStore.users[user.id].relationship = null"
                @follow="shoutsStore.users[user.id].following = true"
                @unfollow="shoutsStore.handleUnfollow(user.id)"
                @block="shoutsStore.handleBlock(user.id)"
                @blocked="shoutsStore.handleBlock(user.id)"
            />

        </div>
        <div class="text-xs">{{ shout.private ? 'private' : 'public' }}</div>
        <div class="whitespace-pre-wrap">
            {{ shout.text }}
        </div>

        <div
            class="text-xs"
            v-if="shout.created_at"
        >
            {{ dayjs(shout.created_at).format("DD MMM YYYY") }} or {{ dayjs(shout.created_at).fromNow() }} - {{ shout.created_at }}
        </div>

        <div v-else class="text-xs">
            Just now...
        </div>

        <button
            v-if="shout.user_id === auth.user?.id"
            class="text-red-500 text-xs"
            @click="deleteShout"
        >
            Delete ?
        </button>

        <button
            v-if="shout.user_id !== auth.user?.id && auth.user?.id"
            class="text-xs font-bold px-1 py-0.5 m-1 border border-black rounded"
            :class="{
                        'bg-gray-200 text-black': ! shout.saved,
                        'bg-green-700 text-white': shout.saved,
                    }"
            @click="saveShout"
        >
            {{ shout.saved ? 'SAVED' : 'Save ?' }}
        </button>

        <div>
            This shout has been saved {{ shout.saves_count }} time(s).
        </div>

        <!--shout: {{ shout }}-->

    </div>

</template>