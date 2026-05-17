<script setup>

import { Head, InfiniteScroll } from '@inertiajs/vue3'
import { computed, onMounted, watch } from 'vue'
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
    feed: {
        type: Boolean,
        default: false
    }
})

const page = usePage()
const auth = page.props.auth

const shoutsStore = useShoutsStore()
const userStore = useUserStore()

// shoutsStore.shouts = structuredClone(props.shouts)
shoutsStore.shouts = props.shouts
shoutsStore.feed = props.feed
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

// onMounted(() => {
//     shoutsStore.shouts = structuredClone(props.shouts)
// })

</script>

<template>

    <Head title="mediaSocial | Shouts" />

    <Layout page="Shouts | mediaSocial">

        <UserNavigation v-if="userStore.user" :user="user" />

        <div v-else class="text-3xl mb-8">
            Recent shouts :
        </div>

        <!--<pre>-->
    <!-- userStore.user: {{ userStore.user ?? 'null' }}-->

    <!--Users length {{ Object.keys(shouts.data.users).length }}-->
<!--
    Users: {{ shoutsStore.users }}-->

    <!--Shouts length: {{ shouts.data.length }}-->

    <!--Shouts: {{ shouts }}-->
    <!--    </pre>-->

        <!-- Show the shout box if the user is logged in and either they are on their own page or they are on the general shouts page -->
        <ShoutBox
            v-if="auth.user && (userStore.own_page || ! user)"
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

        <div class="my-2 fixed bottom-0 left-0 right-0 bg-white">
            page {{ currentPage }} of {{ shouts.last_page }}
        </div>

    </Layout>

</template>