<script setup>
import { Link } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { usePage } from '@inertiajs/vue3'

const page = usePage()
const auth = page.props.auth

defineProps({
title: String
})

</script>

<template>

    <div class="m-8">

        <h1 class="text-center text-5xl">
            <Link :href="base_url">My Project</Link>
        </h1>

        <h2 class="text-3xl">{{ title }}</h2>

        <div class="text-sm m-3">

            <Link :href="base_url + 'shouts'">Shouts</Link> |

            <span v-if="auth.user">
                <Link :href="base_url + 'user/' + auth.user.username + '/shouts'">My Shouts</Link> |
                <Link :href="base_url + 'users'">People</Link> |
                <Link :href="base_url + 'user/' + auth.user.username">Me</Link> |
                <Link :href="base_url + 'edit_profile'">Edit Profile</Link> |
                <span v-if="! auth.user.email_verified_at"><Link :href="base_url + 'verify_email'">Verify your email</Link> | </span>
                <Link :href="base_url + 'logout'">Logout</Link>
            </span>




            <span v-else>
                <Link :href="base_url + 'login'">Login</Link> |
                <Link :href="base_url + 'register'">Register</Link>
            </span>
        </div>

        <div class="m-12 text-base">
        <slot />
        </div>

    </div>

</template>