<script setup>
import { Link } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { usePage } from '@inertiajs/vue3'

import Navigation from '@/Components/Navigation.vue'

const auth = usePage().props.auth

defineProps({
    title: String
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

        <h2 class="text-3xl">{{ title }}</h2>

        <div class="text-sm m-3">

            <Navigation />



            <!--
            <span v-if="auth.user">
                <Link :href="base_url + 'shouts'">Feed</Link> |
                <Link :href="base_url + 'user/' + auth.user.username + '/shouts'">My Shouts</Link> |
                <Link :href="base_url + 'user/' + auth.user.username">My Profile</Link> |
                <span v-if="! auth.user.email_verified_at"><Link :href="base_url + 'verify_email'">Verify your email</Link> | </span>
                <Link :href="base_url + 'logout'">Logout</Link>
            </span>

            <span v-else>
                <Link :href="base_url + 'login'">Login</Link> |
                <Link :href="base_url + 'register'">Register</Link>
            </span>
            -->



        </div>

        <div class="m-12 text-base">
        <slot />
        </div>

    </div>

</template>