import { ref } from 'vue'
import { defineStore } from 'pinia'
import { router } from '@inertiajs/vue3'
import { usePage } from '@inertiajs/vue3'
import { useUserStore } from '@/Stores/User.js'

export const useShoutsStore = defineStore('shouts', () => {

    const userStore = useUserStore()

    const shouts = ref({})
    const users = ref({})
    const removed_user_ids = ref([])
    const page = ref(null)


    function addShout(new_shout) {

        const auth = usePage().props.auth

        shouts.value.data.unshift({
            'id': new_shout.id,
            'user_id': auth.user.id,
            'username': auth.user.username,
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

        // if we are looking at someone else's shouts page then just get user data for that user, for the <User component in <UserNavigation
        if (page.value === 'user_shouts' && Object.keys(users.value).length === 0 && ! userStore.own_page) {
            axios.post('shouts/users',
                { 'user_ids': [userStore.user.id] }
            ).then((result) => {
                users.value = result.data
            })
            return
        }
        else if (page.value === 'user_shouts') return

        // otherwise make a unique list of all the user ids for the shouts that we have, and that aren't already in the list of users that we have
        let user_ids = [...new Set(shouts.value.data.map(item => item.user_id))]

        // if we are looking at another users' saved_shouts page
        if (page.value === 'saved_shouts' && Object.keys(users.value).length === 0 && ! userStore.own_page) {
            user_ids.push(userStore.user.id)
        }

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



    function handleUnfriend(id) {
        // if we are on the shouts page of a user, or on the all-shouts page
        if (page.value !== 'feed') {
            users.value[id].relationship = null
            removePrivateShouts(id)
        }
        else removeShoutsAndUser(id)
    }

    function handleApproveFriendRequest(id) {
        // we refresh the page to see any private shouts that would be visible, unless we are on a saved_shouts page
        if (page.value !== 'saved_shouts') {
            router.reload({
                preserveState: true,
                preserveScroll: true,
            })
        }
        users.value[id].relationship = 'friend'
    }

    function handleUnfollow(id) {
        users.value[id].following = false
        if (page.value === 'feed') removeShoutsAndUser(id)
    }

    function handleBlock(id) {
        // if we are on the shouts page or saved_shouts page of the user we are blocking
        if (userStore.user?.id === id) {
            router.get('/shouts')
        }
        else removeShoutsAndUser(id)
    }







    return {
        shouts, users, removed_user_ids, page,
        addShout, getUsers, removePrivateShouts, removeShoutsAndUser, handleUnfriend, handleApproveFriendRequest, handleUnfollow, handleBlock
    }


})