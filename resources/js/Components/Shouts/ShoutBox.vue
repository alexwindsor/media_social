<script setup>

import { ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useGroupsStore } from '@/Stores/Groups.js'

import axios from 'axios'
const auth = usePage().props.auth
const groupsStore = useGroupsStore()

const shout_text = ref('')
const private_shout = ref(null)

// if we are not on a group page then we need to get the shouts_privacy_default value for the user
if (Object.keys(groupsStore.group).length === 0) {
    axios.post('get_user_preferences',
        { 'preferences': ['user_preferences.shouts_privacy_default'] })
        .then((response) => {
        private_shout.value = response.data.shouts_privacy_default !== 1
    })
}
// otherwise private_shout matches group.private
else {
    private_shout.value = groupsStore.group.private === 1
}

const emit = defineEmits(['addShout'])

function submit() {

    if (!shout_text.value.length) return

    axios.post('/shout', {
        'shout_text': shout_text.value,
        'private_shout': private_shout.value,
        'group_id': groupsStore.group.id ?? null,
    }).then((result) => {
        emit('addShout', {
            'id': result.data.id,
            'user_id': auth.user.id,
            'username': auth.user.username,
            'private': private_shout.value,
            'group_id': groupsStore.group.id,
            'group_name': groupsStore.group.name ?? null,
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

        <label
            class="block"
            :class="{ 'text-gray-500': groupsStore.group.id }"
        >
            <input
                dusk="private_shout"
                type="checkbox"
                v-model="private_shout"
                :disabled="groupsStore.group.id"
            >
            Visible to friends only ?
        </label>

        <button dusk="submit" class="block border border-black rounded p-1 m-1" @click="submit">
            Shout !
        </button>
    </div>
</template>
