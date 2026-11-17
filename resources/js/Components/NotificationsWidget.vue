<script setup>
import { usePage } from '@inertiajs/vue3'
import { ref, onMounted } from 'vue'
import { useNotificationsStore } from '@/Stores/Notifications.js'
import Notification from "@/Components/Notification.vue";

const auth = usePage().props.auth
const notificationsStore = useNotificationsStore()

const show_toggle = ref(false)



function open() {
    show_toggle.value = true
    notificationsStore.getNotifications('unread')
}

function close() {
    show_toggle.value = false
    notificationsStore.notifications = {}
}

onMounted(() => {
    Echo.private(`users.${auth.user.id}`)
        .listen('.notification-count-updated', (e) => {
            e.increment ? notificationsStore.count++ : notificationsStore.count--

            if (e.increment && show_toggle.value) {
                notificationsStore.getNotifications('first_unread')
            }
        })
        .listen('.notification-count-reset', (e) => {
            notificationsStore.count = 0
        })
})


</script>

<template>


    <button
        v-if="notificationsStore.count > 0 && ! show_toggle"
        dusk="notifications-widget-open"
        @click="open"
        class="border border-black rounded p-2"
    >
        ({{ notificationsStore.count }})
    </button>

    <button
        v-if="show_toggle"
        dusk="notifications-widget-close"
        @click="close"
        class="border border-black rounded p-2"
    >
        [ X ]
    </button>

    <div v-if="show_toggle">
        <Notification
            v-for="notification in notificationsStore.notifications"
            :key="notification.id"
            :notification="notification"
        />
    </div>


    <!--
    <pre>
        notificationsStore.count: {{ notificationsStore.count }}

        auth.user.notifications_count: {{ auth.user.notifications_count }}

        notifications: {{ notificationsStore.notifications }}

        show_toggle: {{ show_toggle }}
    </pre>


    -->




</template>