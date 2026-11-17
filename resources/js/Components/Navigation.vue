<script setup>
import { Link } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { usePage } from '@inertiajs/vue3'

const auth = usePage().props.auth

</script>

<template>

    <span v-if="auth.user">
        <Link :href="base_url + 'shouts'">Feed</Link> |
        <Link :href="base_url + 'groups'">Groups</Link> |
        <Link :href="base_url + 'user/' + auth.user.username + '/shouts'">Me</Link> |
        <span v-if="! auth.user.email_verified_at"><Link :href="base_url + 'verify_email'">Verify your email</Link> | </span>
        <Link :href="base_url + 'logout'">Logout</Link>
    </span>

    <span v-if="! auth.user">
        <Link :href="base_url + 'groups'">Groups</Link> |
        <Link :href="base_url + 'login'">Login</Link> |
        <Link :href="base_url + 'register'">Register</Link>
    </span>

</template>