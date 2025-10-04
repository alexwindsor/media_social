<script setup>
import { Head } from '@inertiajs/vue3'
import { ref } from 'vue'
import Layout from '@/Pages/Layout.vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()
const auth = page.props.auth

const props = defineProps({
    users: {
        type: Object,
        required: true
    }
})


const users = ref(props.users)


function refreshUsers() {

    axios.get('user/refreshindex')
        .then((response) => {
            users.value = response.data
        })
}






function toggleFriend(friend_user_id, friends) {

    if (! friends) {
        axios.post('user/send_friend_request',
            { 'friend_user_id': friend_user_id }
        ).then((response) => {
            if (response.data) console.log('true!')
            else console.log('false...')
        })
    }
    else {
        axios.post('user/unfriend',
            { 'friend_user_id': friend_user_id }
        ).then((response) => {
            console.log(response.data)
        })
    }
    refreshUsers()
}

function approveOrCancelFriendRequest(user_id, approve_or_cancel) {

    let end_point = 'user/' + approve_or_cancel + '_friend_request';
    axios.post(end_point, { 'friend_user_id': user_id })
    refreshUsers()
}



function toggleFollow(user_id, following) {

    if (! following) {
        axios.post('user/follow', { 'following_user_id': user_id })
    }
    else {
        axios.post('user/unfollow', {'following_user_id': user_id})
    }
    refreshUsers()
}





function toggleBlock(user_id, blocked) {

    if (! blocked) {
        axios.post('user/block', { 'blocked_user_id': user_id })
    }
    else {
        axios.post('user/unblock', {'blocked_user_id': user_id})
    }
    refreshUsers()
}



</script>

<template>

    <Layout page="Users | mediaSocial" :user="auth.user">

        Welcome to my website <span v-if="auth"><a :href="'user/' + auth.user.username + '/shouts/'" class="font-bold underline">{{ auth.user.username }}</a>.</span> <span v-else>. You are not logged in.</span>


        <br><br>

        <button class="rounded bg-green-500 p-1 m-1 text-white" @click="refreshUsers">test refresh data</button>

        <h1 class="text-2xl mt-2">Friends:</h1>
        <div
            v-for="user in users.friends"
            class="flex"
        >
            <div class="w-96">
                {{ user.name }} ({{ user.id }})
            </div>

            <div>
                <button
                    class="bg-red-300 rounded px-1 m-1 border border-black"
                    @click="toggleFriend(user.id, true)"
                >
                    un-friend
                </button>
            </div>

            <div>
                <button
                    class="bg-red-300 rounded px-1 m-1 border border-black"
                    @click="toggleBlock(user.id, false)"
                >
                    block
                </button>
            </div>
        </div>


        <h1 class="text-2xl mt-2">Respond to their friend request:</h1>
        <div
            v-for="user in users.friend_acceptance_pending"
            class="flex"
        >
            <div class="w-96">
                {{ user.name }} ({{ user.id }})
            </div>

            <div>
                <button
                    class="bg-green-300 rounded px-1 m-1 border border-black"
                    @click="approveOrCancelFriendRequest(user.id, 'approve')"
                >
                    Accept their friend request
                </button>
            </div>

            <div v-if="! users.following.some(following_user => following_user.id === user.id)">
                <button
                    class="bg-green-300 rounded px-1 m-1 border border-black"
                    @click="toggleFollow(user.id, false)"
                >
                    Reject friend request and Follow
                </button>
            </div>

            <div>
                <button
                    class="bg-red-300 rounded px-1 m-1 border border-black"
                    @click="toggleBlock(user.id, false)"
                >
                    block
                </button>
            </div>
        </div>


        <h1 class="text-2xl mt-2">Awaiting your friend request:</h1>
        <div
            v-for="user in users.friend_request_sent"
            class="flex"
        >
            <div class="w-96">
                {{ user.name }} ({{ user.id }})
            </div>

            <div>
                <button
                    class="bg-green-300 rounded px-1 m-1 border border-black"
                    @click="approveOrCancelFriendRequest(user.id, 'cancel')"
                >
                    Cancel friend request
                </button>
            </div>

            <div v-if="! users.following.some(following_user => following_user.id === user.id)">
                <button
                    class="bg-green-300 rounded px-1 m-1 border border-black"
                    @click="toggleFollow(user.id, false)"
                >
                    Follow
                </button>
            </div>


            <div>
                <button
                    class="bg-red-300 rounded px-1 m-1 border border-black"
                    @click="toggleBlock(user.id, false)"
                >
                    block
                </button>
            </div>
        </div>

        <h1 class="text-2xl mt-2">Following:</h1>
        <div
            v-for="user in users.following"
            class="flex"
        >
            <div class="w-96">
                {{ user.name }} ({{ user.id }})
            </div>

            <div>
                <button
                    class="bg-green-300 rounded px-1 m-1 border border-black"
                    @click="toggleFollow(user.id, true)"
                >
                    Un-follow
                </button>
            </div>

            <div>
                <button
                    class="bg-green-300 rounded px-1 m-1 border border-black"
                    @click="toggleFriend(user.id, false)"
                >
                    Send friend request
                </button>
            </div>

            <div>
                <button
                    class="bg-red-300 rounded px-1 m-1 border border-black"
                    @click="toggleBlock(user.id, false)"
                >
                    block
                </button>
            </div>
        </div>

        <div v-if="users.followers.length">
            <h1 class="text-2xl mt-2">Followers:</h1>
            <div
                v-for="user in users.followers"
                class="flex"
            >
                <div class="w-96">
                    {{ user.name }} ({{ user.id }})
                </div>

                <div>
                    <button
                        class="bg-green-300 rounded px-1 m-1 border border-black"
                        @click="toggleFriend(user.id, false)"
                    >
                        Send friend request
                    </button>
                </div>

                <div v-if="! users.following.some(following_user => following_user.id === user.id)">
                    <button
                        class="bg-green-300 rounded px-1 m-1 border border-black"
                        @click="toggleFollow(user.id, false)"
                    >
                        Follow Back
                    </button>
                </div>

                <div>
                    <button
                        class="bg-red-300 rounded px-1 m-1 border border-black"
                        @click="toggleBlock(user.id, false)"
                    >
                        block
                    </button>
                </div>
            </div>
        </div>

        <h1 class="text-2xl mt-2">Blocked:</h1>
        <div
            v-for="user in users.blocked"
            class="flex"
        >
            <div class="w-96">
                {{ user.name }} ({{ user.id }})
            </div>

            <div>
                <button
                    class="bg-green-300 rounded px-1 m-1 border border-black"
                    @click="toggleBlock(user.id, true)"
                >
                    Un-block
                </button>
            </div>
        </div>


        <br><br><br><br><br>

        <pre>
            {{users}}
        </pre>

    </Layout>

    <Head title="Users" />

</template>