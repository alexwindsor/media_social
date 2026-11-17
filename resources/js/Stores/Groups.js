import { ref } from 'vue'
import { defineStore } from 'pinia'
import { router, usePage } from '@inertiajs/vue3'
import { useShoutsStore } from '@/Stores/Shouts.js'
import { base_url } from '@/base_url.js'

export const useGroupsStore = defineStore('groups', () => {

    const groups = ref({})
    const group = ref({})
    const group_invites = ref({})
    const friends_to_invite = ref({})
    const members = ref([])
    const show_members_toggle = ref(false)
    const invite_friends_toggle = ref(false)



    const auth = usePage().props.auth
    const shoutsStore = useShoutsStore()

    function show_hide_members() {
        show_members_toggle.value = ! show_members_toggle.value

        if (! members.value.length && show_members_toggle.value) {
            axios.get('groups/getMembers/' + group.value.id).then((response) => {
                members.value = response.data
                // get any extra user relationship data that we need for these members for the User component
                shoutsStore.getUsers(members.value.map(member => member.user_id))
            })
        }
    }

    function join() {

        if (! auth.user) return

        axios.get('groups/joinPublicGroup/' + group.value.id)
            .then(() => {
                group.value.role = 'subscriber'
                members.value.push({'user_id': auth.user.id, 'username': auth.user.username, 'role': 0})
            })
    }

    function leave() {

        if (! auth.user) return

        axios.post('groups/leave/' + group.value.id,
            { 'role': group.value.role })
            .then(() => {

                // if this is a private group then redirect to the groups page
                if (group.value.private) {
                    // window.location.href = base_url + 'groups/'
                    router.visit(base_url + 'groups/', { replace: true })
                }

                group.value.role = null
                const index = members.value.findIndex(member => member.user_id === auth.user.id)
                if (index !== -1) {
                    members.value.splice(index, 1)
                }
            })
    }

    function removeMember(id) {

        if (! ['owner', 'admin'].includes(group.value.role)) return

        if (! confirm('Are you sure you want to remove ' + members.value.find(member => member.user_id === id)?.username)) return

        axios.post('groups/removeMember/', {
            'group_id': group.value.id,
            'group_role': group.value.role,
            'user_id': id,
            'user_role': members.value.find(member => member.user_id === id)?.role === 1 ? 'admin' : 'subscriber'
        }).then(() => {
            members.value = members.value.filter(member => member.user_id !== id);

            // if the group is private then all the user's shouts will have been deleted
            if (group.value.private === 1) {
                shoutsStore.shouts.data = shoutsStore.shouts.data.filter(
                    shout => shout.user_id !== id
                );
            }
        })
    }

    function getFriendsToInvite() {

        invite_friends_toggle.value = ! invite_friends_toggle.value

        if (invite_friends_toggle.value && Object.keys(friends_to_invite.value).length === 0) {
            axios.post(base_url + 'groups/getFriendsToInvite/', {
                'group_id': group.value.id,
                'role': group.value.role,
            })
            .then((response) => {
                friends_to_invite.value = response.data
            })
        }

    }

    function inviteFriend(friend_id) {

        axios.post(base_url + 'groups/inviteFriend/', {
            'group_id': group.value.id,
            'role': group.value.role,
            'friend_id': friend_id
        }).then(() => {
                // remove the invited friend from the list of friends to invite
                friends_to_invite.value = friends_to_invite.value.filter(friend => friend.user_id !== friend_id)
            })

    }

    function deleteGroup() {

        if (! confirm('Are you sure you want to delete the group and all the posts in it ?')) return

        axios.post(base_url + 'groups/deleteGroup/', {
            'group_id': group.value.id
        }).then(() => {
            router.visit(base_url + 'groups/', { replace: true })
        })

    }

    function acceptInvite(invite) {

        axios.post('groups/acceptInviteToJoinGroup', {
            'invite_id': invite.id,
            'group_id': invite.group_id
        }).then(() => {
            router.visit(base_url + 'groups/' + invite.name.toLowerCase().replace(/ /g, '_'))
        })

    }

    function deleteInvite(invite_id) {

        axios.get('groups/deleteInvite/' + invite_id).then(() => {
            group_invites.value = group_invites.value.filter(invite => invite.id !== invite_id)
        })

    }

    function makeAdminOrSubscriber(user_id, current_role) {

        // current_role = 1 : admin
        // current_role = 0 : subscriber

        let new_role = current_role === 1 ? 'subscriber' : 'admin'

        axios.post('groups/changeMemberRole', {
            'user_id': user_id,
            'new_role': new_role,
            'group_id': group.value.id,
            'group_role': group.value.role
        }).then(() => {
            const member = members.value.find(member => member.user_id === user_id)
            if (member) member.role = current_role === 1 ? 0 : 1
        })
    }

    return {
        show_hide_members, join, leave, removeMember, getFriendsToInvite, inviteFriend, deleteGroup, acceptInvite, deleteInvite, makeAdminOrSubscriber,
        groups, group, group_invites, friends_to_invite, members, show_members_toggle, invite_friends_toggle
    }

})