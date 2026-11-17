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
                window.location.reload()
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


    function updateFollowed(id, lists, is_follower) {

        lists.forEach((list) => {
            switch (list) {
                case 'profile_page':
                    if (userStore.user.id === id) userStore.user.follower = is_follower
                    break
                case 'friends':
                    const friend = friends.value.find(friend => friend.id === id)
                    if (friend) friend.follower = is_follower
                    break
                case 'friend_requests_received':
                    const friend_request_received = friend_requests_received.value.find(friend_request_received => friend_request_received.id === id)
                    if (friend_request_received) friend_request_received.follower = is_follower
                    break
                case 'friend_requests_sent':
                    const friend_request_sent = friend_requests_sent.value.find(friend_request_sent => friend_request_sent.id === id)
                    if (friend_request_sent) friend_request_sent.follower = is_follower
                    break
                case 'followers':
                    const follower = followers.value.find(follower => follower.id === id)
                    if (follower) follower.follower = is_follower
                    break
                case 'following':
                    const following_user = following.value.find(following_user => following_user.id === id)
                    if (following_user) following_user.follower = is_follower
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
            if (id === userStore.user.id) window.location.reload()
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

    function cancelFriendRequest(id, username = null, friend_request_cancelled = null) {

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

    function followed(id) {

        if (userStore.own_page) {

            axios.post('/getUsernameAndRelationships', { user_id: id, data: 'friends' })
                .then((result) => {
                    let relationship = null
                    if (result.data.user_id === id) relationship = 'friend_request_received'
                    else if (result.data.friend_user_id === id) relationship = 'friend_request_sent'

                    followers.value.push({ id: id, username: result.data.username, follower: true, relationship: relationship })
                })

        }
        // if we are on the profile page of the person who has followed us
        else if (userStore.user.id === id) {
            following.value.push({ id: auth.user.id, username: auth.user.username, following: true, relationship: null })

            updateFollowed(id, ['profile_page'], true)
            return
        }

        updateFollowed(id, ['profile_page', 'friends', 'friend_requests_received', 'friend_requests_sent', 'followers', 'following'], true)
    }

    function unfollowed(id) {

        // if we are on our own page
        if (userStore.own_page) {
            followers.value = followers.value.filter(item => item.id !== id)
        }
        // if we are on the page of the person who unfollowed us
        else if (id === userStore.user.id) {
            following.value = following.value.filter(item => item.id !== auth.user.id)
        }

        updateFollowed(id, ['profile_page', 'friends', 'friend_requests_received', 'friend_requests_sent', 'followers', 'following'], false)
    }

    function receivedFriendRequest(id) {

        // if we are on our own page
        if (userStore.own_page) {
            axios.post('/getUsernameAndRelationships', { user_id: id, data: 'follows' })
                .then((result) => {
                    friend_requests_received.value.push({ id: id, username: result.data.username, following: result.data.following, follower: result.data.follower, relationship: 'friend_request_received' })
                })
        }
        // if we are on the page of the person who sent us a friend request
        else if (id === userStore.user.id) {
            updateRelationships(id, ['profile_page'], 'friend_request_received')
            return
        }
        updateRelationships(id, ['friends', 'followers', 'following'], 'friend_request_received')
    }

    function sentReceivedFriendRequest(id, sent_or_received) {

        let relationship = sent_or_received === 'sent' ? 'friend_request_sent' : 'friend_request_received'

        // if we are on our own page
        if (userStore.own_page) {
            axios.post('/getUsernameAndRelationships', { user_id: id, data: 'follows' })
                .then((result) => {
                    if (sent_or_received === 'sent') {
                        friend_requests_sent.value.push({ id: id, username: result.data.username, following: result.data.following, follower: result.data.follower, relationship: 'friend_request_received' })
                    }
                    else {
                        friend_requests_received.value.push({ id: id, username: result.data.username, following: result.data.following, follower: result.data.follower, relationship: 'friend_request_received' })
                    }
                })
        }
        // if we are on the page of the person who sent us a friend request
        else if (id === userStore.user.id) {
            updateRelationships(id, ['profile_page'], relationship)
            return
        }
        updateRelationships(id, ['friends', 'followers', 'following'], relationship)
    }

    function friendRequestCancelled(id) {

        if (userStore.own_page) {
            // remove them from friend_requests_received list
            friend_requests_received.value = friend_requests_received.value.filter(item => item.id !== id)
        }
        else {
            updateRelationships(id, ['profile_page', 'friends'], null)
        }
        updateRelationships(id, ['followers', 'following'], null)

    }

    function friendRequestApproved(id) {

        if (userStore.own_page) {
            // copy the user from the friend_requests_sent list to the friends list
            let index = friend_requests_sent.value.findIndex(user => user.id === id)
            // if it isn't there, look in friend_requests_received list
            if (index === -1) {
                index = friend_requests_received.value.findIndex(user => user.id === id)
            }

            if (index !== -1) {
                let user = friend_requests_sent.value.splice(index, 1)[0]
                user.relationship = 'friend'
                friends.value.push(user)
                // remove from followers and following
                followers.value = followers.value.filter(item => item.id !== id)
                following.value = following.value.filter(item => item.id !== id)
            }

        }
        // if we are on the page of the person who accepted the friend request then refresh the page
        else if (id === userStore.user.id) {
            window.location.reload()
        }
        else {
            updateRelationships(id, ['friends', 'followers', 'following'], 'friend')
        }

    }

    function unfriended(id) {

        if (userStore.own_page) {
            // remove from friends list
            friends.value = friends.value.filter(item => item.id !== id)
        }
        // if we are on the page of the person who unfriended us
        else if (id === userStore.user.id) {
            window.location.reload()
        }
        else {
            updateRelationships(id, ['friends', 'followers', 'following'], null)
        }

    }


    return {
        unfriend,
        approveFriendRequest,
        sendFriendRequest,
        cancelFriendRequest,
        follow,
        unfollow,
        block,
        followed,
        unfollowed,
        receivedFriendRequest,
        sentReceivedFriendRequest,
        friendRequestCancelled,
        friendRequestApproved,
        unfriended,
        relationships, friends, friend_requests_received, friend_requests_sent, followers, following, blocked
    }

})