<script setup>

import { onMounted, onUnmounted, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useRenderDate } from '@/Composables/RenderDate.js'
import { useShoutsStore } from '@/Stores/Shouts.js'
import { useCommentsStore } from '@/Stores/Comments.js'
import Comment from '@/Components/Shouts/Comment.vue'
import AddComment from "@/Components/Shouts/AddComment.vue";

const auth = usePage().props.auth
const { renderDate } = useRenderDate()
const shoutsStore = useShoutsStore()
const commentsStore = useCommentsStore()


const props = defineProps({
    any_comments: {
        type: Boolean,
        required: true
    },
    own_shout: {
        type: Boolean,
        required: true
    },
})


commentsStore.getComments(props.own_shout)


onMounted(() => {

    Echo.private(`comments.${commentsStore.shout_id}`)

        .listen('.comment-added', (e) => {
            // add the comment to the comment tree
            commentsStore.addComment(e.new_comment_id, e.comment_id, e.username, e.comment_text)
        })
        .listen('.comment-deleted', (e) => {
            // remove the comment and its replies from the tree and update the shout's comment count
            commentsStore.removeComment(e.comment_id, e.comments_deleted)
        })

})

onUnmounted(() => {
    Echo.leave(`comments.${commentsStore.shout_id}`)
})


</script>

<template>

<div class="bg-green-900 text-white p-1 rounded w-fit">

    <div v-if="any_comments">
        <div
            v-for="comment in commentsStore.commentTree"
            :key="comment.id"
        >
            <Comment
                :comment="comment"
                :start="true"
            />
        </div>
    </div>

<AddComment v-if="auth.user" />

</div>



</template>