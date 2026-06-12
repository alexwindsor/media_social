<script setup>

import { Head, InfiniteScroll } from '@inertiajs/vue3'
import { computed, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'

import Layout from '@/Components/Layout.vue'
import ShoutBox from '@/Components/Shouts/ShoutBox.vue'
import Shout from '@/Components/Shouts/Shout.vue'
import UserNavigation from '@/Components/UserNavigation.vue'

import { useShoutsStore } from '@/Stores/Shouts.js'
import { useUserStore } from '@/Stores/User.js'


const props = defineProps({
    shouts: {
        type: Object,
        required: true
    },
    user: {
        type: Object,
        default: null
    },
    page: {
        type: String,
        default: null
    }
})

const page = usePage()
const auth = page.props.auth

const shoutsStore = useShoutsStore()
const userStore = useUserStore()

shoutsStore.shouts = props.shouts
shoutsStore.page = props.page
userStore.user = props.user
userStore.own_page = props.user?.id === auth.user?.id

// make array of user ids from the list of shouts
shoutsStore.getUsers()

watch(() => props.shouts, (newShouts) => {
    shoutsStore.shouts = newShouts
    shoutsStore.getUsers()
})

const currentPage = computed(() => {
    // Extract ?page=x from the URL, default to 1
    const match = page.url.match(/[?&]page=(\d+)/)
    return match ? Number(match[1]) : 1
})


</script>

<template>

    <Head title="mediaSocial | Shouts" />

    <Layout page="Shouts | mediaSocial">
        <!--
        userStore.user: {{ userStore.user }}<br>
        user: {{ user }}<br>
        shoutsStore.users: {{ shoutsStore.users }}<br>
        combined: {{ { ...userStore.user, ...shoutsStore.users[userStore.user.id] } }}<br>
        -->

        <UserNavigation
            v-if="['user_shouts', 'saved_shouts'].includes(shoutsStore.page)"
            :user="{ ...userStore.user, ...shoutsStore.users[userStore.user.id] }"
            :page="shoutsStore.page"
            @send-friend-request="shoutsStore.users[user.id].relationship = 'friend_request_sent'"
            @cancel-friend-request="shoutsStore.users[user.id].relationship = null"
            @follow="shoutsStore.users[user.id].following = true"
            @unfollow="shoutsStore.users[user.id].following = false"
            @block="shoutsStore.handleBlock(user.id)"
            @blocked="shoutsStore.handleBlock(user.id)"
            @unfriend="shoutsStore.handleUnfriend(user.id)"
            @approve-friend-request="shoutsStore.handleApproveFriendRequest(user.id)"
        />

        <div v-else class="text-3xl mb-8">
            <span v-if="shoutsStore.page === null">All recent shouts</span>
            <span v-if="shoutsStore.page === 'feed'">Shouts from your feed</span>
        </div>

        <!-- show the shoutbox if the user is logged in and they are on either the home or feed pages or on their own shouts page -->
        <ShoutBox
            v-if="auth.user && ([null, 'feed'].includes(shoutsStore.page) || (shoutsStore.page === 'user_shouts' && userStore.own_page))"
            @add-shout="shoutsStore.addShout($event)"
        />

        <div v-if="! shouts.data.length">
            No shouts found...
        </div>

        <InfiniteScroll v-else data="shouts">
            <div v-for="shout in shoutsStore.shouts.data" :key="shout.id">
                <Shout
                    v-if="! shoutsStore.removed_user_ids.includes(shout.user_id)"
                    :shout="shout"
                    :user="shoutsStore.users[shout.user_id]"
                />
            </div>

            <!--
            shoutsStore.shouts.data = shoutsStore.shouts.data.filter(item => item.id !== shout.id)
            -->
        </InfiniteScroll>

        <div class="my-2 fixed bottom-0 left-0 right-0 bg-white border border-black">
            page {{ currentPage }} of {{ shouts.last_page }}
        </div>

    </Layout>

</template>