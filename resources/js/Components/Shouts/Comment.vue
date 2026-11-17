<script setup>

import { ref } from 'vue'
import { usePage, Link } from '@inertiajs/vue3'
import { useRenderDate } from '@/Composables/RenderDate.js'
import User from '@/Components/User.vue'
import Comment from '@/Components/Shouts/Comment.vue'
import { useShoutsStore } from '@/Stores/Shouts.js'
import { useCommentsStore } from '@/Stores/Comments.js'
import AddComment from "@/Components/Shouts/AddComment.vue";



const auth = usePage().props.auth
const { renderDate } = useRenderDate()
const shoutsStore = useShoutsStore()
const commentsStore = useCommentsStore()


const props = defineProps({
    comment: {
        type: Object,
        required: true
    },
    start: {
        type: Boolean,
        default: false
    }
})

commentsStore.add_comment_toggles[props.comment.id] = false


</script>

<template>

    <div
        class="mb-4"
        :class="{'ml-16' : ! start}"
    >
        <div class="mr-2 p-1 border border-black rounded bg-white text-black w-fit">

            <Link
                class="block text-sm font-bold underline"
                :href="'/user/' + comment.username + '/shouts'"
                target="_blank"
            >
                {{ comment.username }}
            </Link>
                [{{ comment.id }}] {{ comment.text }}
        </div>

        <button
            v-if="auth.user"
            class="text-white text-sm"
            @click="commentsStore.toggleAddComment(comment.id)"
        >
            {{ commentsStore.add_comment_toggles[comment.id] ? 'cancel' : 'reply' }}
        </button>

        <button
            v-if="auth.user?.username === comment.username"
            class="ml-3 bg-red-500 text-white rounded px-1 text-sm"
            @click="commentsStore.deleteComment(comment)"
        >
            delete
        </button>

        <AddComment
            v-if="auth.user && commentsStore.add_comment_toggles[comment.id]"
            :comment_id="comment.id"
        />

        <!-- recursive Comment component -->
        <div v-if="comment.comments.length > 0">
            <div v-for="comment in comment.comments" >
                <Comment :comment="comment" />
            </div>
        </div>



    </div>

</template>