<script setup>
import { usePage } from '@inertiajs/vue3'
import { ref } from 'vue'
import axios from "axios";
import Notification from "@/Components/Notification.vue";

const auth = usePage().props.auth

const notifications = ref({})
const notifications_count = ref(0)
const show_toggle = ref(false)


function getNotifications() {

    if (! show_toggle.value) {
        show_toggle.value = true

        axios.get('/notifications').then((result) => {
            notifications.value = result.data
            auth.user.notifications_count = 0
        })
    }
    else show_toggle.value = false
}




</script>

<template>

    <button
        v-if="auth.user.notifications_count > 0"
        dusk="notifications-widget-open"
        @click="getNotifications"
        class="border border-black rounded p-2"
    >
        ({{ auth.user.notifications_count }})
    </button>

    <button
        v-if="auth.user.notifications_count === 0 && show_toggle"
        dusk="notifications-widget-close"
        @click="show_toggle = false"
        class="border border-black rounded p-2"
    >
        [ X ]
    </button>


    <div v-if="show_toggle">
        <Notification
            v-for="notification in notifications"
            :notification="notification"
        />
    </div>



</template>