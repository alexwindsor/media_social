<script setup>
import { ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { useRenderDate } from '@/Composables/RenderDate.js'
import { useNotificationsStore } from '@/Stores/Notifications.js'

const auth = usePage().props.auth
const { renderDate } = useRenderDate()
const notificationsStore = useNotificationsStore()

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
            show_mark_as_unread_button.value = false

            notification.value.unread = true
            // update the notifications count
            notificationsStore.count++

    })

}

</script>

<template>

        <div
            class="border border-black rounded p-2 m-1"
            :class="{ 'font-bold': notification.unread }"
        >
            <div v-if="notification.type === 'FriendRequest'">
                You received a friend request from
                <Link
                    :href="base_url + 'user/' + notification.data.sender_username"
                    class="underline"
                    target="_blank"
                    >
                    {{ notification.data.sender_username }}
                </Link>
            </div>

            <div v-if="notification.type === 'Follow'">
                <Link
                    v-if="notification.data.sender_username.length"
                    :href="base_url + 'user/' + notification.data.sender_username"
                    class="underline"
                    target="_blank"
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
                    target="_blank"
                >
                    {{ notification.data.sender_username }}
                </Link>
            </div>

            <div v-if="notification.type === 'ShoutSaved'">
                <Link
                    v-if="notification.data.sender_username.length"
                    :href="base_url + 'user/' + notification.data.sender_username + '/saved_shouts'"
                    class="underline"
                    target="_blank"
                >
                    {{ notification.data.sender_username }}
                </Link>
                <span v-else>Someone</span>
                saved your shout (shout_id: {{ notification.data.shout_id }})
            </div>


            <div v-if="notification.type === 'Message' && notification.data.sender_id !== auth.user.id">
                You received a message from
                <Link
                    :href="base_url + 'user/' + notification.data.sender_username + '/shouts'"
                    class="underline"
                    target="_blank"
                >
                    {{ notification.data.sender_username}}
                </Link> :
                <div>
                    {{ notification.data.message.substring(0, 10) }}...
                </div>

                <Link
                    :href="base_url + 'messages/' + notification.data.sender_username"
                    class="underline"
                    target="_blank"
                >
                    Go to the conversation
                </Link>
            </div>


            <div v-if="notification.type === 'NewComment'">
                <Link
                    :href="base_url + 'user/' + notification.data.commenter_username + '/shouts'"
                    class="underline"
                    target="_blank"
                >
                    {{ notification.data.commenter_username}}
                </Link>
                commented on your shout ({{ notification.data.shout_id }}) :
                <div class="italic">
                    {{ notification.data.comment_text }}
                </div>
            </div>

            <div v-if="notification.type === 'GroupInvite'">
                <Link
                    :href="base_url + 'user/' + notification.data.sender_username + '/shouts'"
                    class="underline"
                    target="_blank"
                >
                    {{ notification.data.sender_username}}
                </Link>
                invited you to join the group <span class="font-bold">{{ notification.data.group_name }}</span>
                Go to the
                <Link
                :href="base_url + 'groups/'"
                class="underline"
                target="_blank"
                >groups</Link> page to respond
            </div>


            <div class="text-xs">
                {{ renderDate(notification.created_at) }}
            </div>

            <button
                v-if="show_mark_as_unread_button"
                class="bg-black text-white text-xs rounded px-1 font-normal"
                @click="markAsUnread"
            >
                Mark as unread
            </button>
        </div>

</template>
