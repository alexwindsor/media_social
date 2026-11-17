<script setup>

import { Head, InfiniteScroll } from '@inertiajs/vue3'
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'

import Layout from '@/Components/Layout.vue'
import ShoutBox from '@/Components/Shouts/ShoutBox.vue'
import Shout from '@/Components/Shouts/Shout.vue'
import Group from '@/Components/Shouts/Group.vue'
import UserNavigation from '@/Components/UserNavigation.vue'

import { useShoutsStore } from '@/Stores/Shouts.js'
import { useUserStore } from '@/Stores/User.js'
import { useGroupsStore } from '@/Stores/Groups.js'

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
    },
    group: {
        type: Object,
        default: {}
    }
})

const page = usePage()
const auth = page.props.auth

const shoutsStore = useShoutsStore()
const userStore = useUserStore()
const groupsStore = useGroupsStore()

const toggle_search_box = ref(false)

shoutsStore.shouts = props.shouts
shoutsStore.users = {} // this is necessary if a user has just logged in and needs to refresh user relationship data
shoutsStore.page = props.page
userStore.user = props.user
userStore.own_page = props.user?.id === auth.user?.id
groupsStore.group = props.group

// make array of users from the list of shouts
shoutsStore.getUsers()

watch(() => props.shouts, (newShouts) => {
    shoutsStore.shouts = {
        ...newShouts,
        data: newShouts.data.filter(shout =>
            !shoutsStore.removed_private_shout_ids.includes(shout.id)
        )
    }
    shoutsStore.getUsers()
})

const currentPage = computed(() => {
    // Extract ?page=x from the URL, default to 1
    const match = page.url.match(/[?&]page=(\d+)/)
    return match ? Number(match[1]) : 1
})

onMounted(() => {

    if (! auth.user) return

    Echo.private(`users.${auth.user.id}`)
        .listen('.friend-request-received', (e) => {
            shoutsStore.users[e.friend_request_user_id] && (shoutsStore.users[e.friend_request_user_id].relationship = 'friend_request_received')
        })
        .listen('.friend-request-cancelled', (e) => {
            shoutsStore.users[e.friend_request_cancelled_user_id] && (shoutsStore.users[e.friend_request_cancelled_user_id].relationship = null)
        })
        .listen('.friend-request-accepted', (e) => {
            shoutsStore.handleApproveFriendRequest(e.friend_request_accepted_user_id)
        })
        .listen('.unfriended', (e) => {
            shoutsStore.handleUnfriend(e.unfriended_user_id)
        })
        .listen('.followed', (e) => {
            shoutsStore.users[e.followed_user_id] && (shoutsStore.users[e.followed_user_id].follower = true)
        })
        .listen('.unfollowed', (e) => {
            shoutsStore.users[e.unfollowed_user_id] && (shoutsStore.users[e.unfollowed_user_id].follower = false)
        })
        .listen('.blocked', (e) => {
            shoutsStore.handleBlock(e.blocker_user_id)
        })
})

onUnmounted(() => {
    if (! auth.user) return
    Echo.leave(`users.${auth.user.id}`)
})

</script>

<template>

    <Layout page="Shouts | mediaSocial">

        <!--
        <pre>
            shoutsStore.shouts: {{ shoutsStore.shouts }}
        </pre>


        <pre>
           userStore.user.id = {{userStore.user.id}}
            shoutsStore.users: {{ shoutsStore.users }}
        </pre>
        -->

        <!--
        userStore.user: {{ userStore.user }}<br>
        user: {{ user }}<br>
        combined: {{ { ...userStore.user, ...shoutsStore.users[userStore.user.id] } }}<br>

        <pre>
            groupsStore.group:
            {{ groupsStore.group }}
        </pre>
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

        <Group v-if="shoutsStore.page === 'group'" />

        <!--
            show the shoutbox if
            the user is logged in and
            they are on either the home or feed pages or
            on their own shouts page or
            on a group page that they are either an owner, admin or a subscriber to
         -->
        <ShoutBox
            v-if="
                auth.user &&
                ([null, 'feed'].includes(shoutsStore.page) ||
                (shoutsStore.page === 'user_shouts' && userStore.own_page)) ||
                (shoutsStore.page === 'group' && groupsStore.group.role !== null)
            "
            @add-shout="shoutsStore.addShout($event)"
        />


        <button
            class="text-underline m-3 text-sm"
            @click="toggle_search_box = ! toggle_search_box"
        >
            {{ toggle_search_box ? 'x' : 'search'}}
        </button>

        <div
            v-if="toggle_search_box"
            class="border border-black rounded p-3 my-3"
        >
            <input
                type="text"
                v-model="shoutsStore.search_shouts"
                class="block border border-black w-1/2 p-1 m-2"
                placeholder="...search shouts"
            />
            <input
                v-if="shoutsStore.page !== 'user_shouts'"
                type="text"
                v-model="shoutsStore.search_users"
                class="block border border-black w-1/2 p-1 m-2"
                placeholder="...search users"
            />

            <button
                class="border border-black rounded m-3 p-3"
                :class="{ 'bg-gray-400' : shoutsStore.search_shouts.length < 2 && shoutsStore.search_users.length < 2 }"
                @click="shoutsStore.filterShouts()"
                :disabled="shoutsStore.search_shouts.length < 2 && shoutsStore.search_users.length < 2"
            >
                SEARCH
            </button>

        </div>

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
        </InfiniteScroll>

        <div class="my-2 fixed bottom-0 left-0 right-0 bg-white border border-black">
            page {{ currentPage }} of {{ shouts.last_page }}
        </div>

    </Layout>

    <Head title="mediaSocial | Shouts" />

</template>