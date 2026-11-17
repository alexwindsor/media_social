<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3'
import { onMounted, ref } from 'vue'
import Layout from '@/Components/Layout.vue'
import UserNavigation from '@/Components/UserNavigation.vue'
import { useNotificationsStore } from '@/Stores/Notifications.js'
import { base_url } from '@/base_url.js'

const auth = usePage().props.auth


const props = defineProps({
    friends: {
        type: Array,
        required: true
    },
    friend_username: {
        type: String,
        default: null
    }
})


const friend = ref({})
const message = ref('')
const old_messages = ref([])


if (props.friend_username) {
    friend.value = props.friends.find(f => f.username === props.friend_username)
    getMessages(friend)

    console.log('friend ' + JSON.stringify(friend.value))
    // console.log('friend ' + friend.value)
}
else {
    console.log('no friend selected')
}


function getMessages() {

    if (! friend) return

    axios.get('/messages/retrieve/' + friend.value.id)
        .then((result) => {
            old_messages.value = result.data
    })

}

function send() {

    if (! friend) return

    axios.post(
        '/messages/send',
        { friend_id: friend.value.id, message: message.value }
    ).then(() => {
        message.value = ''
    })
}


onMounted(() => {


    Echo.private(`users.${auth.user.id}`)
        .listen('.message-sent', (e) => {

            old_messages.value.push({
                id: e.notificationId,
                data: {
                    message: e.message,
                    sender_id: e.sender_id,
                    sender_username: e.sender_username
                },
                created_at: new Date().toISOString()
            });

        })

})

</script>

<template>

    <Head title="mediaSocial | Messages" />

    <Layout title="mediaSocial | Messages" page="messages">

        <UserNavigation
            :user="{ id: auth.user.id, username: auth.user.username }"
            page="messages"
        />


        <div class="grid grid-cols-6">

            <div
                v-if="friends.length"
                class="col-span-1 m-7 bg-green-200 p-4 rounded w-fit"
            >

                <div
                    v-for="friend in friends"
                >
                    <Link
                        :href="base_url + 'messages/' + friend.username"
                        class="block bg-white text-black rounded p-1 m-1"
                    >
                        {{ friend.username }}
                    </Link>
                </div>
            </div>

            <div v-else class="col-span-1">
                you have no friends
            </div>

            <div class="col-span-5 bg-purple-300">

                <div v-if="friend.id">

                    <div class="bg-white">
                        {{ friend.username }}
                    </div>


                    <div
                        v-for="message in old_messages"
                        :key="message.id"
                        class="bg-gray-600 text-white p-2 m-3 rounded w-fit"
                    >

                        <div
                            v-if="message.data.sender_id !== auth.user.id"
                        >
                            from <b>{{ message.data.sender_username }}</b>
                        </div>

                        <div v-else>
                            from you...
                        </div>

                        <pre class="whitespace-pre-line">
                        {{ message.data.message }}
                        </pre>

                        <div class="text-xs">
                         Sent {{ message.created_at }}
                        </div>


                    </div>


                    <textarea
                        class="m-3 rounded p-2 block w-5/6"
                        v-model="message"
                        rows="2"
                    />

                    <button
                        class="p-1 m-3 rounded bg-black text-white"
                        :disabled="! message.length"
                        @click="send()"
                    >
                        Send
                    </button>
                </div>





            </div>


        </div>

    </Layout>
</template>
