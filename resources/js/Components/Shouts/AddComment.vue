<script setup>

import { ref } from 'vue'
import { usePage } from '@inertiajs/vue3'

import { useCommentsStore } from '@/Stores/Comments.js'

const auth = usePage().props.auth


const commentsStore = useCommentsStore()

const props = defineProps({
    comment_id: {
        type: Number,
        default: null
    },
})

const comment = ref('')

function submitComment() {
    if (! comment.value.length) return
    commentsStore.submitComment(props.comment_id, comment.value)
    comment.value = ''
    commentsStore.add_comment_toggles[props.comment_id] = false
}

</script>

<template>

    <div class="bg-white text-black border border-black rounded-lg flex">

        <textarea
            v-model="comment"
            maxlength="900"
            class="border border-black rounded p-1 m-1"
            placeholder="...your comment"
        >

        </textarea>

        <button
            class="border border-black rounded px-2 py-1 m-1"
            :class="{
                'bg-gray-400': ! comment.length,
                'bg-gray-150': comment.length
            }"
            @click="submitComment"
            :disabled="! comment.length"
        >
            Add comment
        </button>

    </div>


</template>