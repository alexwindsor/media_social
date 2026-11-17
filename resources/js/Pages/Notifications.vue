<script setup>
import { Head, usePage } from '@inertiajs/vue3'
import { onMounted, ref } from 'vue'
import Layout from '@/Components/Layout.vue'
import UserNavigation from '@/Components/UserNavigation.vue'
import Notification from '@/Components/Notification.vue'
import { useNotificationsStore } from '@/Stores/Notifications.js'
import axios from "axios";

const auth = usePage().props.auth
const notificationsStore = useNotificationsStore()

const props = defineProps({
    notifications: {
        type: Array,
        required: true
    },
})

notificationsStore.notifications = props.notifications


onMounted(() => {
    Echo.private(`users.${auth.user.id}`)
        .listen('.notification-count-updated', (e) => {
            e.increment ? notificationsStore.count++ : notificationsStore.count--
            if (e.increment) notificationsStore.getNotifications('first_unread')
            else if (! e.increment) notificationsStore.getNotifications('all')
        })
        .listen('.notification-deleted', (e) => {
            notificationsStore.deleteNotification(e.id)
        })
})


</script>

<template>

    <Head title="mediaSocial | Notifications" />

    <Layout title="mediaSocial | Notifications" page="notifications">

        <UserNavigation
            :user="{ id: auth.user.id, username: auth.user.username }"
            page="notification"
        />

        <div class="text-2xl">Notifications</div>

        <div v-if="notificationsStore.notifications.length > 0" class="mb-5">
            You have {{ notificationsStore.count }} unread notifications, {{ notificationsStore.notifications.length }} in total
        </div>

        <Notification
            v-if="notificationsStore.notifications.length"
            v-for="notification in notificationsStore.notifications"
            :notification="notification"
            :key="notification.id"
        />

        <div v-else>
            You don't have any notifications
        </div>

        <!--
        <pre>
            notificationsStore.count: {{notificationsStore.count}}

            {{ notificationsStore.notifications }}
        </pre>
        -->

    </Layout>
</template>
