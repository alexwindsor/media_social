<script setup>
import { Link } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { usePage } from '@inertiajs/vue3'

import Navigation from '@/Components/Navigation.vue'
import NotificationsWidget from '@/Components/NotificationsWidget.vue'

const auth = usePage().props.auth

defineProps({
    title: {
        type: String,
        default: null
    },
    page: {
        type: String,
        default: null
    }
})



</script>

<template>

    <div class="m-8">

        <h1 class="text-center text-8xl">
            <Link :href="base_url">
                <span class="italic">media</span>:
                <span class="font-bold">SOCIAL</span>
            </Link>
        </h1>
        <div class="text-sm">Welcome {{ auth.user?.username ?? 'STRANGER' }}</div>

        <div class="grid grid-cols-6">
            <div class="col-span-3 text-sm m-3">
                <Navigation />
            </div>

            <div
                v-if="auth.user?.email_verified_at && page !== 'notifications'"
                class="col-span-3 m-3"
            >
                <NotificationsWidget />
            </div>

        </div>

        <h2 class="text-3xl">{{ title }}</h2>




        <div class="m-12 text-base">
        <slot />
        </div>

    </div>

</template>