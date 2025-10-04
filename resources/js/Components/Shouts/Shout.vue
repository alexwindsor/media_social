<script setup>
import { router } from '@inertiajs/vue3'
import { ref } from "vue"
import { usePage } from '@inertiajs/vue3'
import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime'

dayjs.extend(relativeTime)

const page = usePage()
const auth = page.props.auth

const props = defineProps({
    shout: {
        type: Object,
        required: true
    }
})

const emit = defineEmits(['deleteShout'])

function deleteShout() {

    if(! confirm('Delete this shout?')) return

    axios.delete('/shout', {
        data: {
            id: props.shout.id,
            user_id: props.shout.user_id
        }
    }).then(() => {
        emit('deleteShout')
    })
}

</script>

<template>

    <div class="border border-black p-1 m-1 bg-gray-200 text-lg">
        <div class="text-xl">{{ shout.username }}</div>
        <div class="text-xs">{{ shout.private ? 'private' : 'not private' }}</div>
        {{ shout.text }}
        <div class="text-xs">{{ dayjs(shout.created_at).format("DD MMM YYYY") }} or {{ dayjs(shout.created_at).fromNow() }}</div>

        <button
            v-if="shout.user_id === auth.user?.id"
            class="text-red-500 text-xs"
            @click="deleteShout"
        >
            Delete ?
        </button>

    </div>

</template>