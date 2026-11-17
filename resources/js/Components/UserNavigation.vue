<script setup>
import { Link } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { usePage } from '@inertiajs/vue3'
import User from '@/Components/User.vue'

const auth = usePage().props.auth

defineProps({
    user: {
        type: Object,
        required: true
    },
    page: {
        type: String,
        required: true
    }
})

const emit = defineEmits([
    'unfriend',
    'sendFriendRequest',
    'approveFriendRequest',
    'cancelFriendRequest',
    'follow',
    'unfollow',
    'block',
    'unblock',
    'blocked'
])

</script>

<template>

    <div class="bg-purple-100 p-1.5 rounded">

        <!--user: {{ user }}-->

        <div class="text-3xl mb-3">
            <span v-if="user?.id === auth.user?.id">
                You
                <img
                    class="m-3 block"
                    width="50"
                    :src="'/storage/profile_images/' + user.username + '.jpg'"
                    @error="$event.target.src='/storage/profile_images/generic.jpg'"
                >
            </span>



            <User
                v-else
                :user="user"
                @unfriend="emit('unfriend')"
                @approve-friend-request="emit('approveFriendRequest', $event)"
                @cancel-friend-request="emit('cancelFriendRequest')"
                @send-friend-request="emit('sendFriendRequest')"
                @follow="emit('follow')"
                @unfollow="emit('unfollow')"
                @block="emit('block')"
                @blocked="emit('blocked')"
            />

        </div>

        <div class="mb-3">
            <Link
                class="mr-3"
                :class="{'underline': page === 'profile'}"
                :href="base_url + 'user/' + user.username"
            >Profile</Link>

            <Link
                class="mr-3"
                :class="{'underline': page === 'user_shouts'}"
                :href="base_url + 'user/' + user.username + '/shouts'"
            >Shouts</Link>

            <Link
                v-if="user.show_saves"
                class="mr-3"
                :class="{'underline': page === 'saved_shouts'}"
                :href="base_url + 'user/' + user.username + '/saved_shouts'"
            >Saved Shouts</Link>

            <Link
                class="mr-3"
                :href="base_url + 'user/' + user.username + '/media'"
            >Media</Link>

            <Link
                :href="base_url + 'user/' + user.username + '/trees'"
                class="mr-3"
                :class="{'underline': page === 'trees'}"
            >Trees</Link>

            <Link
                v-if="auth.user?.id === user.id"
                :href="base_url + 'notifications'"
                class="mr-3"
                :class="{'underline': page === 'notifications'}"
            >Notifications</Link>

            <Link
                v-if="auth.user?.id === user.id"
                :href="base_url + 'messages'"
                class="mr-3"
                :class="{'underline': page === 'messages'}"
            >Messages</Link>

            <Link
                v-if="auth.user?.id === user.id"
                :href="base_url + 'edit_profile'"
                class="mr-3"
                :class="{'underline': page === 'edit_profile'}"
            >Edit Profile &amp; Preferences</Link>

        </div>


    </div>

</template>