<script setup>

import { ref } from "vue"
import { usePage } from '@inertiajs/vue3'
import axios from "axios";

const page = usePage()
const auth = page.props.auth

const shout_text = ref('')
const private_shout = ref(false)

const emit = defineEmits(['addShout'])

function submit() {

    if (!shout_text.value.length) return

    axios.post('/shout', {
        'shout_text': shout_text.value,
        'private_shout': private_shout.value
    }).then((result) => {
        emit('addShout', {
            'id': result.data.id,
            'user_id': auth.user.id,
            'username': auth.user.username,
            'private': private_shout.value,
            'text': shout_text.value,
            'created_at': result.data.created_at
        })
        shout_text.value = ''
    })
}

</script>

<template>

    <div>

        <textarea class="block border border-black rounded p-1 m-1" v-model="shout_text" />

        <label class="block">
            <input type="checkbox" v-model="private_shout">
            Visible to friends only ?
        </label>

        <button class="block border border-black rounded p-1 m-1" @click="submit">
            Shout !
        </button>

    </div>

</template>
