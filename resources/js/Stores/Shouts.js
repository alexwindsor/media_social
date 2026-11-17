import { ref } from 'vue'
import { defineStore } from 'pinia'
import { router } from '@inertiajs/vue3'
import { useUserStore } from '@/Stores/User.js'
import { useGroupsStore } from '@/Stores/Groups.js'
import { base_url } from '@/base_url.js'

export const useShoutsStore = defineStore('shouts', () => {

    const userStore = useUserStore()
    const groupStore = useGroupsStore()

    const shouts = ref({})
    const users = ref({})
    const removed_user_ids = ref([])
    const removed_private_shout_ids = ref([])
    const page = ref(null)
    const search_shouts = ref('')
    const search_users = ref('')

    function addShout(new_shout) {

        shouts.value.data.unshift({
            'id': new_shout.id,
            'user_id': new_shout.user_id,
            'username': new_shout.username,
            'text': new_shout.text,
            'private': new_shout.private,
            'group_name': groupStore.group ? null : new_shout.group_name,
            'comments_count': 0,
            'saves_count': 0,
            'created_at': new_shout.created_at
        })

        // add the user to the users object if not already there
        if (! users.value[new_shout.user_id]) {

            users.value[new_shout.user_id] = {
                id: new_shout.user_id,
                username: new_shout.username,
                relationship: null,
                following: 0,
                follower: 0
            }
        }
    }

    function getUsers(new_user_ids = []) {

        if (page.value === 'group' && ! users.value[groupStore.group.owner_id]) {
            new_user_ids.push(groupStore.group.owner_id)
        }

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

        new_user_ids = [...new Set([
            ...new_user_ids,
            ...user_ids.filter(id => !users.value[id])
        ])]

        if (! new_user_ids.length) return

        // if the new_user_ids array has been passed, for example on a group page to get data for the owner and members, then we need the user data for something other than shouts
        axios.post('shouts/users',
            { 'user_ids': new_user_ids }
        ).then((result) => {
            users.value = { ...users.value, ...result.data }
        })

    }

    function removePrivateShouts(id) {


        const removed = shouts.value.data.filter(shout =>
            shout.private === 1 && shout.user_id === id
        )

        removed_private_shout_ids.value.push(
            ...removed.map(shout => shout.id)
        )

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

        users.value[id] && (users.value[id].relationship = null)

        // remove them completely from feed page
        if (page.value === 'feed') removeShoutsAndUser(id)
        else removePrivateShouts(id)
    }

    function handleApproveFriendRequest(id) {

        users.value[id] && (users.value[id].relationship = 'friend')
        users.value[id] && (users.value[id].following = 0)
        users.value[id] && (users.value[id].follower = 0)

        // we refresh the page to see any private shouts that would be visible,
        // unless we are on the saved_shouts page of the person that we've just become friends with
        if (! (page.value === 'saved_shouts' && userStore.user.id === id)) router.reload()
    }

    function handleUnfollow(id) {

        users.value[id] && (users.value[id].following = false)
        if (page.value === 'feed') removeShoutsAndUser(id)
    }

    function handleBlock(id) {

        // if we are on the shouts page or saved_shouts page of the user we are blocking
        if (userStore.user?.id === id) {
            router.get('/shouts')
        }
        // if we are looking at a private group and we block the owner of that group, we also need to redirect
        else if (page.value === 'group' && groupStore.group.owner_id == id && groupStore.group.private === 1) {
            router.visit(base_url + 'groups/', { replace: true })
        }
        else removeShoutsAndUser(id)

        // if it is a public group then we set the group.owner_id to null, then this should make the User component disappear
        if (page.value === 'group' && groupStore.group.private === 0 && groupStore.group.owner_id == id) {
            groupStore.group.owner_id = null
        }
    }

    function filterShouts() {

/*
        if (search_shouts.value.length < 2 && search_users.value.length < 2) return

        if (search_shouts.value.length >= 2) {
            search_shouts.value = search_shouts.value.toLowerCase()
            shouts.value.data = shouts.value.data.filter(shout =>
                shout.text.toLowerCase().includes(search_shouts.value)
            )
        }

        if (search_users.value.length >= 2) {
            search_users.value = search_users.value.toLowerCase()
            shouts.value.data = shouts.value.data.filter(shout => {
                const username = users.value[shout.user_id]?.username ?? ''
                return username.toLowerCase().includes(search_users.value)
            });
        }
*/

        let url = '/'

        switch (page.value) {
            case 'feed':
                url += 'shouts'
                break
            case 'user_shouts':
                url += 'user/' + userStore.user.username + '/shouts'
                break
            case 'saved_shouts':
                url += 'user/' + userStore.user.username + '/saved_shouts'
                break
            case 'group':
                url += 'groups/' + groupStore.group.name
                break
            default:
                url = '/'
        }

        router.get(url, {
            search_shouts: search_shouts.value.length >= 2
                ? search_shouts.value : null,

            search_users: search_users.value.length >= 2
                ? search_users.value : null

        }, {
            only: ['shouts'],
            preserveState: true,
            replace: true,
            reset: ['shouts']
        });


    }






    return {
        shouts, users, removed_user_ids, removed_private_shout_ids, page, filterShouts,
        addShout, getUsers, handleUnfriend, handleApproveFriendRequest, handleUnfollow, handleBlock, search_shouts, search_users
    }


})