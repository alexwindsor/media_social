import { ref, onMounted } from 'vue'
import { defineStore } from 'pinia'
import { usePage } from '@inertiajs/vue3'

export const useShoutsStore = defineStore('shouts', () => {

    const auth = usePage().props.auth

    const shouts = ref({})
    const users = ref({})
    const removed_user_ids = ref([])
    const feed = false

    function addShout(new_shout) {

        shouts.value.data.unshift({
            'id': new_shout.id,
            'user_id': auth.user.id,
            'text': new_shout.text,
            'private': new_shout.private,
            'created_at': new_shout.created_at
        })

        if (! users.value[auth.user.id]) {
            users.value[auth.user.id] = {
                id: auth.user.id,
                username: auth.user.username,
                relationship: null,
                following: 0,
                follower: 0
            }
        }
    }

    function getUsers() {

        let user_ids = [...new Set(shouts.value.data.map(item => item.user_id))]
        user_ids = user_ids.filter(id => ! removed_user_ids.value.includes(id))
        let new_user_ids = [...new Set(user_ids.filter(id => ! users.value[id]))]

        if (! new_user_ids.length) return

        axios.post('shouts/users',
            { 'user_ids': new_user_ids }
        ).then((result) => {
            users.value = { ...users.value, ...result.data }
        })
    }

    function removePrivateShouts(id) {
        shouts.value = {
            ...shouts.value,
            data: shouts.value.data.filter(shout =>
                ! (shout.private === 1 && shout.user_id === id)
            )
        }
    }

    function removeShoutsAndUser(id) {
        removed_user_ids.value.push(id)
        delete users.value[id]

        shouts.value = {
            ...shouts.value,
            data: shouts.value.data.filter(shout => shout.user_id !== id)
        }
    }


    return {
        shouts, users, removed_user_ids, feed,
        addShout, getUsers, removePrivateShouts, removeShoutsAndUser
    }


})