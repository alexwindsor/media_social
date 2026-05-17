<script setup>
import { Link } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { usePage } from '@inertiajs/vue3'

const auth = usePage().props.auth

defineProps({
    user: {
        type: Object,
        required: true
    }
})

</script>

<template>

    <div class="text-2xl">
        {{ user?.id === auth.user?.id ? 'Your' : user.username + '\'s' }} profile
    </div>

    <div>
        <Link :href="base_url + 'user/' + user.username">Profile</Link> |
        <Link :href="base_url + 'user/' + user.username + '/shouts'">Shouts</Link> |
        <!--<Link :href="base_url + 'user/' + user.username + '/portfolio'">Portfolio</Link> |-->
        <Link
            v-if="auth.user?.id === user.id"
            :href="base_url + 'edit_profile'"
        >
            Edit Profile &amp; Preferences
        </Link>



    </div>



</template>