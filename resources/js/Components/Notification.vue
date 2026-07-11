<script setup>
import { ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { useRenderDate } from '@/Composables/RenderDate.js'

const auth = usePage().props.auth
const { renderDate } = useRenderDate()

const props = defineProps({
    notification: {
        type: Object,
        required: true
    },
})

const notification = ref(props.notification)
const show_mark_as_unread_button = ref(true)

function markAsUnread() {

    axios.post('/notifications/markAsUnread',
        { id: notification.value.id })
        .then(() => {
            notification.value.read_at = false
            show_mark_as_unread_button.value = false
    })

    auth.user.notifications_count++

}

</script>

<template>

        <div
            class="border border-black rounded p-2"
            :class="{'font-bold': ! notification.read_at}"
        >
            <div v-if="notification.type === 'FriendRequest'">
                You received a friend request from
                <Link
                    :href="base_url + 'user/' + notification.data.sender_username"
                    class="underline"
                    >
                    {{ notification.data.sender_username }}
                </Link>
            </div>

            <div v-if="notification.type === 'Follow'">
                <Link
                    v-if="notification.data.sender_username.length"
                    :href="base_url + 'user/' + notification.data.sender_username"
                    class="underline"
                    >
                    {{ notification.data.sender_username }}
                </Link>
                <span v-else>Someone</span>
                is following you
            </div>

            <div v-if="notification.type === 'FriendAccepted'">
                You are now friends with
                <Link
                    :href="base_url + 'user/' + notification.data.sender_username"
                    class="underline"
                >
                    {{ notification.data.sender_username }}
                </Link>
            </div>

            <div v-if="notification.type === 'ShoutSaved'">
                <Link
                    v-if="notification.data.sender_username.length"
                    :href="base_url + 'user/' + notification.data.sender_username + '/saved_shouts'"
                    class="underline"
                >
                    {{ notification.data.sender_username }}
                </Link>
                <span v-else>Someone</span>
                saved your shout (shout_id: {{ notification.data.shout_id }})
            </div>

            <div class="text-xs">
                {{ renderDate(notification.created_at) }}
            </div>

            <button
                v-if="show_mark_as_unread_button"
                class="bg-black text-white text-xs rounded px-1"
                @click="markAsUnread"
            >
                Mark as unread
            </button>
        </div>

</template>
