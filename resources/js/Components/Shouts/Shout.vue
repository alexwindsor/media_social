<script setup>

import { onMounted, ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { useRenderDate } from '@/Composables/RenderDate.js'
import User from '@/Components/User.vue'
import Comments from '@/Components/Shouts/Comments.vue'

import { useShoutsStore } from '@/Stores/Shouts.js'
import { useCommentsStore } from '@/Stores/Comments.js'
import { useGroupsStore } from '@/Stores/Groups.js'

const auth = usePage().props.auth
const { renderDate } = useRenderDate()
const shoutsStore = useShoutsStore()
const commentsStore = useCommentsStore()
const groupsStore = useGroupsStore()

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
        data: { 'shout_id': shout.id, 'group_id': groupsStore?.group.id ?? null, 'group_role': groupsStore?.group.role ?? null }
    }).then(() => {
        let index = shoutsStore.shouts.data.findIndex(item => item.id === shout.id)
        if (index !== -1) shoutsStore.shouts.data.splice(index, 1)
    }).catch((error) => {
        console.log('error trying to delete:')
        console.log(error)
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

function togglePrivate() {

    // you can't choose whether a shout is public or private if it is in a group because that is decided by the private field of the group
    if (shoutsStore.page === 'group') return;

    let route = shout.private ? 'makePublic' : 'makePrivate'

    axios.post('/shout/' + route, { shout_id: shout.id }).then(() => {
        shout.private = ! shout.private
    })
}

onMounted(() => {
    if (commentsStore.comment_toggles[shout.id] === undefined) {
        commentsStore.comment_toggles[shout.id] = false
    }
})

</script>

<template>

    <div
        class="border border-black p-1 m-1 bg-gray-200 text-lg"
        :dusk="'shout_' + shout.id"
    >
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
                :shout_id="shout.id"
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

        <Link
            v-if="shout.group_name"
            :href="base_url + 'groups/' + shout.group_name.toLowerCase().replace(/ /g, '_')"
            class="block bg-green-950 text-white w-fit p-1.5 text-sm rounded"
        >
            From the {{ shout.group_name }} group
        </Link>

        <button
            :dusk="'toggle_private_public_shout_' + shout.id"
            class="bg-black rounded px-1 py-0.5 text-white text-xs"
            :class="{
                'border border-red-500 font-bold': shout.user_id === auth.user?.id && shout.group_name === null && shoutsStore.page !== 'group'
            }"
            @click="togglePrivate"
            :disabled="shout.user_id !== auth.user?.id || shout.group_name !== null || shoutsStore.page === 'group'"
        >
            {{ shout.private ? 'private' : 'public' }}
        </button>

        <div class="whitespace-pre-wrap">
            [{{ shout.id }}] {{ shout.text }}
        </div>

        <div
            class="text-xs"
            v-if="shout.created_at"
        >
            {{ renderDate(shout.created_at) }}
        </div>

        <div v-else class="text-xs">
            Just now...
        </div>

        <button
            :dusk="'delete_shout_' + shout.id"
            v-if="shout.user_id === auth.user?.id || groupsStore?.group.role === 'admin' || groupsStore?.group.role === 'owner'"
            class="text-red-500 text-xs"
            @click="deleteShout"
        >
            Delete ?
        </button>

        <button
            :dusk="'save_shout_' + shout.id"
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

        <div v-if="shout.saves_count > 0">
            This shout has been saved {{ shout.saves_count }} time(s).
        </div>

        <!-- don't show the comments button if the user is not logged in and there are no comments -->
        <button
            v-if="! (auth.user === null && shout.comments_count === 0)"
            class="block text-xs bg-gray-800 text-white px-1 my-1 rounded"
            @click="commentsStore.toggleComments(shout.id)"
        >
            Comments ({{ shout.comments_count }})
        </button>

        <Comments
            v-if="commentsStore.comment_toggles[shout.id]"
            :any_comments="shout.comments_count > 0"
            :own_shout="shout.user_id === auth?.user?.id"
        />
    </div>

</template>