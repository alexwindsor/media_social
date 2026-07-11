<script setup>

import { ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import axios from 'axios'

const auth = usePage().props.auth

const shout_text = ref('')
const private_shout = ref(null)

axios.post('get_user_preferences', {'preferences': ['user_preferences.shouts_privacy_default']}).then((response) => {
    private_shout.value = response.data.shouts_privacy_default !== 1
})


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
        <textarea
            dusk="shout_box"
            v-model="shout_text"
            maxlength="2000"
            class="block border border-black rounded p-1 m-1"
        />

        <label class="block">
            <input dusk="private_shout" type="checkbox" v-model="private_shout">
            Visible to friends only ?
        </label>

        <button dusk="submit" class="block border border-black rounded p-1 m-1" @click="submit">
            Shout !
        </button>
    </div>
</template>
