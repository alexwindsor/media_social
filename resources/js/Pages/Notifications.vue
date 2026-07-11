<script setup>
import { Head, usePage } from '@inertiajs/vue3'
import Layout from '@/Components/Layout.vue'
import UserNavigation from '@/Components/UserNavigation.vue'
import Notification from '@/Components/Notification.vue'

const auth = usePage().props.auth

const props = defineProps({
    notifications: {
        type: Array,
        required: true
    },
})

</script>

<template>

    <Head title="mediaSocial | Notifications" />

    <Layout title="mediaSocial | Profile">

        <UserNavigation
            :user="{ id: auth.user.id, username: auth.user.username }"
            page="notification"
        />


        <div class="text-2xl">Notifications</div>

        <Notification
            v-for="notification in notifications"
            :notification="notification"
        />

    </Layout>
</template>
