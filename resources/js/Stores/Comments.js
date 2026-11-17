import { ref } from 'vue'
import { defineStore } from 'pinia'
import { useShoutsStore } from '@/Stores/Shouts.js'
import { usePage } from '@inertiajs/vue3'

export const useCommentsStore = defineStore('comments', () => {

    const shoutsStore = useShoutsStore()
    const page = usePage()

    const shout_id = ref(null)
    const commentTree = ref([])
    const comment_toggles = ref({})
    const add_comment_toggles = ref({})
    const deleted_count = ref(0)

    function toggleComments(id) {

        // the id here is the shout_id

        let wasOpen = comment_toggles.value[id]
        shout_id.value = id

        // make comments on all shouts close
        Object.keys(comment_toggles.value).forEach((key) => {
            comment_toggles.value[key] = false
        })

        // toggle open or shut the comments on the shout that was clicked on
        comment_toggles.value[id] = ! wasOpen
        commentTree.value = []
        add_comment_toggles.value = {}
    }

    function toggleAddComment(id) {

        // the id here is the comment id

        let wasOpen = add_comment_toggles.value[id]

        Object.keys(add_comment_toggles.value).forEach((key) => {
            add_comment_toggles.value[key] = false
        })

        add_comment_toggles.value[id] = ! wasOpen
    }

    function getComments(own_shout) {
        axios.post('/shout/' + shout_id.value + '/get_comments', { own_shout: own_shout })
            .then((result) => {
                commentTree.value = buildCommentTree(result.data)
                const shout = shoutsStore.shouts.data.find(shout => shout.id === shout_id.value)
                shout.comments_count = result.data.length
            })
    }


    function buildCommentTree(comments, parentId = null) {
        return comments
        .filter(comment => comment.comment_id === parentId)
            .map(comment => ({
                ...comment,
                comments: buildCommentTree(comments, comment.id)
            }));
    }

    function submitComment(comment_id, text) {
        axios.post('/shout/' + shout_id.value + '/comment', {
            'comment_id': comment_id,
            'text': text
        })
    }

    function addComment(id, comment_id, username, text) {
        // increment the comments_count of the shout
        const shout = shoutsStore.shouts.data.find(shout => shout.id === shout_id.value)
        if (shout) shout.comments_count += 1

        // add the comment to the comment tree
        if (! comment_id) {
            commentTree.value.push({
                'id': id,
                'comment_id': null,
                'username': username,
                'text': text,
                'comments': []
            })
        }
        else {
            addCommentToTree(commentTree.value, {
                'id': id,
                'comment_id': comment_id,
                'username': username,
                'text': text,
                'comments': []
            })
        }

    }

    function addCommentToTree(comments, newComment) {
        for (const comment of comments) {

            // Is this the parent of the new comment?
            if (comment.id === newComment.comment_id) {
                comment.comments.push(newComment);
                return true;
            }

            // Otherwise, search this comment's children
            if (comment.comments.length > 0) {
                const added = addCommentToTree(comment.comments, newComment);

                if (added) {
                    return true;
                }
            }
        }

        return false;
    }



    function deleteComment(comment) {

        const shout = shoutsStore.shouts.data.find(shout => shout.id === shout_id.value)
        if (! shout) return

        // delete the comments from the database
        axios.post('/comment/delete/' + comment.id, {
            shout_id: shout.id,
            shout_user_id: shout.user_id
        })
            // .then(() => {
            //     // update the comments_count field in the shout
            //     let deleted_comments_count = countDescendants(comment)
            //     shout.comments_count = shout.comments_count - deleted_comments_count
            //
            //     // delete the comment and its children from the commentTree
            //     deleteCommentsRecursively(comment.id)
            // })

    }

    function removeComment(comment_id, comments_deleted) {

        // update the comments count on the shout
        const shout = shoutsStore.shouts.data.find(shout => shout.id === shout_id.value)
        shout.comments_count = shout.comments_count - comments_deleted

        // delete the comment and its children from the commentTree
        deleteCommentsRecursively(comment_id)
    }


    function deleteCommentsRecursively(id, comments = commentTree.value) {
        for (let i = comments.length - 1; i >= 0; i--) {
            const comment = comments[i]
            if (comment.id === id) {
                // deleted_count.value += countDescendants(comment)
                comments.splice(i, 1)
                return true
            }
            if (deleteCommentsRecursively(id, comment.comments)) return true
        }
        return false
    }



    function countDescendants(comment) {
        let count = 1

        for (const child of comment.comments) {
            count += countDescendants(child)
        }

        return count
    }



    return {
        toggleComments, toggleAddComment, getComments, submitComment, deleteComment, addComment, removeComment,
        comment_toggles, add_comment_toggles, shout_id, commentTree
    }

})