import { ref } from 'vue'
import { defineStore } from 'pinia'
import { usePage } from '@inertiajs/vue3'
import { useProfileStore } from '@/Stores/Profile.js'

// This represents a particular user whose pages we are looking at, like Shouts or Profile. They may be the same user as the person logged in.

export const useUserStore = defineStore('user', () => {

    const profileStore = useProfileStore()

    const user = ref(null)
    const own_page = ref(null) // boolean true if logged in user is looking at their own page

    function populateUserRelationshipData() {

        if (! own_page.value) {

            if (profileStore.relationships.friends) user.value.relationship = 'friend'
            else if (profileStore.relationships.friend_request_received) user.value.relationship = 'friend_request_received'
            else if (profileStore.relationships.friend_request_sent) user.value.relationship = 'friend_request_sent'
            else user.value.relationship = null

            if (profileStore.relationships.follower) user.value.follower = true
            if (profileStore.relationships.following) user.value.following = true

            return
        }

        profileStore.friends.forEach((user) => user.relationship = 'friend')

        // go through all the followers to see if any are also in friends request received or sent list
        profileStore.followers.forEach((user) => {

            user.relationship = null

            if (profileStore.friend_requests_received.some(friend_request_received => friend_request_received.id === user.id)) {
                user.relationship = 'friend_request_received'
            }
            else if (profileStore.friend_requests_sent.some(friend_request_sent => friend_request_sent.id === user.id)) {
                user.relationship = 'friend_request_sent'
            }

            if (profileStore.following.some(following => following.id === user.id)) user.following = true

            user.follower = true
        })

        // go through all the following to see if any are also in friends request received or sent list
        profileStore.following.forEach((user) => {

            user.relationship = null

            if (profileStore.friend_requests_received.some(friend_request_received => friend_request_received.id === user.id)) {
                user.relationship = 'friend_request_received'
            }
            else if (profileStore.friend_requests_sent.some(friend_request_sent => friend_request_sent.id === user.id)) {
                user.relationship = 'friend_request_sent'
            }

            if (profileStore.followers.some(follower => follower.id === user.id)) user.follower = true

            user.following = true
        })

        // go through all the friend request received to see if any of them are followers or following as well
        profileStore.friend_requests_received.forEach((user) => {
            if (profileStore.followers.some(follower => follower.id === user.id)) user.follower = true
            if (profileStore.following.some(following => following.id === user.id)) user.following = true
            user.relationship = 'friend_request_received'
        })

        // go through all the friend request sent to see if any of them are followers or following as well
        profileStore.friend_requests_sent.forEach((user) => {
            if (profileStore.followers.some(follower => follower.id === user.id)) user.follower = true
            if (profileStore.following.some(following => following.id === user.id)) user.following = true
            user.relationship = 'friend_request_sent'
        })
    }


    return {
        user, own_page, populateUserRelationshipData
    }

})