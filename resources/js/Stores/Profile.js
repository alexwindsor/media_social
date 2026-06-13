import { ref } from 'vue'
import { defineStore } from 'pinia'
import { router } from '@inertiajs/vue3'
import { usePage } from '@inertiajs/vue3'
import { useUserStore } from '@/Stores/User.js'

export const useProfileStore = defineStore('profile', () => {

    const auth = usePage().props.auth
    const userStore = useUserStore()

    const relationships = ref(null)
    const friends = ref(null)
    const friend_requests_received = ref(null)
    const friend_requests_sent = ref(null)
    const followers = ref(null)
    const following = ref(null)
    const blocked = ref(null)



    // updates
    function updateRelationships(id, lists, relationship) {

        lists.forEach((list) => {
            switch (list) {
                case 'profile_page':
                    if (userStore.user.id === id) userStore.user.relationship = relationship
                    break
                case 'friends':
                    const friend = friends.value.find(friend => friend.id === id)
                    if (friend) friend.relationship = relationship
                    break
                case 'friend_requests_received':
                    const friend_request_received = friend_requests_received.value.find(friend_request_received => friend_request_received.id === id)
                    if (friend_request_received) friend_request_received.relationship = relationship
                    break
                case 'friend_requests_sent':
                    const friend_request_sent = friend_requests_sent.value.find(friend_request_sent => friend_request_sent.id === id)
                    if (friend_request_sent) friend_request_sent.relationship = relationship
                    break
                case 'followers':
                    const follower = followers.value.find(follower => follower.id === id)
                    if (follower) follower.relationship = relationship
                    break
                case 'following':
                    const following_user = following.value.find(following => following.id === id)
                    if (following_user) following_user.relationship = relationship
                    break
            }
        })
    }

    function unfriend(id) {
        if (userStore.own_page) friends.value = friends.value.filter(item => item.id !== id)
        else {
            // if a user unfriends someone on their profile page, then refresh the page, because we might need their profile, friends list etc based on their profile settings
            if (id === userStore.user.id) {
                router.reload({
                    preserveState: true,
                    preserveScroll: true,
                })
            }
            else {
                updateRelationships(id, ['profile_page', 'friends', 'followers', 'following'], null)
            }
        }
    }

    function updateFollowing(id, lists, is_following) {

        lists.forEach((list) => {
            switch (list) {
                case 'profile_page':
                    if (userStore.user.id === id) userStore.user.following = is_following
                    break
                case 'friends':
                    const friend = friends.value.find(friend => friend.id === id)
                    if (friend) friend.following = is_following
                    break
                case 'friend_requests_received':
                    const friend_request_received = friend_requests_received.value.find(friend_request_received => friend_request_received.id === id)
                    if (friend_request_received) friend_request_received.following = is_following
                    break
                case 'friend_requests_sent':
                    const friend_request_sent = friend_requests_sent.value.find(friend_request_sent => friend_request_sent.id === id)
                    if (friend_request_sent) friend_request_sent.following = is_following
                    break
                case 'followers':
                    const follower = followers.value.find(follower => follower.id === id)
                    if (follower) follower.following = is_following
                    break
                case 'following':
                    const following_user = following.value.find(following_user => following_user.id === id)
                    if (following_user) following_user.following = is_following
                    break
            }
        })
    }

    function approveFriendRequest(id, username, friend_created) {

        // if friend_created is null it means that no friends connection was made - the friend request had already been cancelled by the other user
        if (! friend_created) {
            if (userStore.own_page) {
                // remove from friend_requests_received list
                friend_requests_received.value = friend_requests_received.value.filter(item => item.id !== id)
                // update followers and following
                updateRelationships(id, ['followers', 'following'], null)
                return
            }
            else {
                if (id === userStore.user.id) {
                    userStore.user.relationship = null
                }
                else {
                    updateRelationships(id, ['profile_page', 'friends', 'followers', 'following'], null)
                }
            }
            return
        }

        if (userStore.own_page) {
            // remove them from friend_requests_received, followers and following lists
            friends.value.push({ id: id, username: username, relationship: 'friend' })
            friend_requests_received.value = friend_requests_received.value.filter(item => item.id !== id)
            followers.value = followers.value.filter(item => item.id !== id)
            following.value = following.value.filter(item => item.id !== id)
        }
        else {
            // if a user approves a friend request on their profile page, then refresh the page, because we might need their profile, friends list etc..
            if (id === userStore.user.id) {
                router.reload({
                    preserveState: true,
                    preserveScroll: true,
                })
            }
            else {
                updateRelationships(id, ['profile_page', 'friends', 'followers', 'following'], 'friend')
            }
        }
    }


    function sendFriendRequest(id, username, follower, following) {
        if (userStore.own_page) {
            // add user to list of friend requests sent
            friend_requests_sent.value.push({ id: id, username: username, relationship: 'friend_request_sent', follower: follower, following: following })
        }
        else {
            updateRelationships(id, ['friends', 'profile_page'], 'friend_request_sent')
        }
        updateRelationships(id, ['followers', 'following'], 'friend_request_sent')
    }

    function cancelFriendRequest(id, username, friend_request_cancelled) {

        let relationship = null

        // if the friend request cannot be cancelled because the other user has already accepted
        if (friend_request_cancelled === -1) {
            approveFriendRequest(id, username, true)
            relationship = 'friend'
        }

        if (userStore.own_page) {
            // remove them from friend_requests_sent list
            friend_requests_sent.value = friend_requests_sent.value.filter(item => item.id !== id)
        }
        else {
            updateRelationships(id, ['profile_page', 'friends'], relationship)
        }
        updateRelationships(id, ['followers', 'following'], relationship)
    }

    function follow(id, username, relationship) {

        if (userStore.own_page) {
            following.value.push({ id: id, username: username, following: true, relationship: relationship })
            updateFollowing(id, ['friend_requests_received', 'friend_requests_sent'], true)
        }
        // if we are on the profile page of the person we want to follow then we need to add ourselves to their list of followers
        else if (userStore.user.id === id) {
            followers.value.push({ id: auth.user.id, username: auth.user.username, following: true, relationship: null })
            updateFollowing(id, ['profile_page'], true)
            return
        }
        else {
            updateFollowing(id, ['profile_page', 'friends', 'following'], true)
        }
        updateFollowing(id, ['followers'], true)
    }

    function unfollow(id) {

        if (userStore.own_page) {
            following.value = following.value.filter(item => item.id !== id)
            updateFollowing(id, ['friend_requests_received', 'friend_requests_sent', 'followers'], false)
        }
        // if we are on the profile page of the person we want to unfollow then we need to add ourselves to their list of followers
        else if (userStore.user.id === id) {
            followers.value = followers.value.filter(follower => follower.id !== auth.user.id)
            updateFollowing(id, ['profile_page'], false)
            return
        }
        else {
            updateFollowing(id, ['profile_page', 'friends', 'following'], false)
        }
        updateFollowing(id, ['followers'], false)
    }

    function block(id, username, justBeenBlocked = false) {

        // if the user blocks someone whilst on their profile page, then redirect to the shouts page
        if (id === userStore.user.id) {
            router.get('/shouts')
            return
        }

        else if (userStore.own_page && ! justBeenBlocked) {
            blocked.value.push({id: id, username: username, relationship: 'blocked'})
        }

        // remove the blocked user from all lists
        friend_requests_received.value = friend_requests_received.value.filter(item => item.id !== id)
        friend_requests_sent.value = friend_requests_sent.value.filter(item => item.id !== id)
        friends.value = friends.value.filter(item => item.id !== id)
        followers.value = followers.value.filter(item => item.id !== id)
        following.value = following.value.filter(item => item.id !== id)
    }


    return {
        unfriend, approveFriendRequest, sendFriendRequest, cancelFriendRequest, follow, unfollow, block,
        relationships, friends, friend_requests_received, friend_requests_sent, followers, following, blocked
    }

})