export function useRelationships() {

    async function unfriend(id) {
        return await axios.post('user/unfriend', {
            'friend_user_id': id
        })
    }

    async function sendFriendRequest(id) {
        return await axios.post('user/send_friend_request',
            { 'friend_user_id': id }
        )
    }

    async function approveFriendRequest(id) {
        return await axios.post('user/approve_friend_request',
            { 'friend_user_id': id }
        )
    }


    async function cancelFriendRequest(id) {
        return await axios.post('user/cancel_friend_request',
            { 'friend_user_id': id }
        )
    }


    async function follow(id) {
        return await axios.post('user/follow',
            { 'following_user_id': id }
        )
    }

    async function unfollow(id) {
        return await axios.post('user/unfollow',
            { 'following_user_id': id }
        )
    }

    async function block(id) {
        return await axios.post('user/block',
            { 'blocked_user_id': id }
        )
    }

    async function unblock(id) {
        return await axios.post('user/unblock',
            { 'blocked_user_id': id }
        )
    }

    return {
        unfriend: unfriend,
        sendFriendRequest: sendFriendRequest,
        approveFriendRequest: approveFriendRequest,
        cancelFriendRequest: cancelFriendRequest,
        follow: follow,
        unfollow: unfollow,
        block: block,
        unblock: unblock
    }
}