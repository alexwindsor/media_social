<script setup>
import { usePage } from '@inertiajs/vue3'
import { computed, onMounted, ref } from 'vue'
import { useGroupsStore } from '@/Stores/Groups.js'

const auth = usePage().props.auth
const groupsStore = useGroupsStore()
const new_group = ref({'name': '', 'description': '', 'private': false})
const new_group_name_error = ref(null)

const submittable = computed(() => {
    return (
        new_group.value.description.length >= 3 &&
        new_group.value.name.length >= 3 &&
        /^[A-Za-z0-9 ]+$/.test(new_group.value.name)
    )
})

function submit() {

    axios.post('groups/add', { new_group: new_group.value })
        .then((response) => {
            groupsStore.groups.push({
                id: response.data,
                name: new_group.value.name,
                description: new_group.value.description,
                private: new_group.value.private,
                role: 'owner'
            })
            new_group_name_error.value = null
            new_group.value = { 'name': '', description: '', private: false }
        }).catch((error) => {
            if (error.response?.data.errors['new_group.name'][0]) {
                new_group_name_error.value = 'That group name is already taken, try another'
            }
    })

}

</script>

<template>

    <div class="bg-yellow-200 rounded-lg m-5 p-5">
        <input
            class="border border-black p-2 rounded block"
            type="text"
            v-model="new_group.name"
            placeholder="group name..."
        >
        <div
            v-if="new_group_name_error"
            class="text-red-500"
        >
            {{ new_group_name_error }}
        </div>
        <div class="text-sm font-bold">Name can only contain letters, numbers or spaces</div>

        <textarea
            class="border border-black p-2 my-3 rounded block"
            v-model="new_group.description"
            placeholder="group description..."
        />

        <label>
            <input
                type="checkbox"
                v-model="new_group.private"
                class="m-3"
            >
            Make group private?
        </label>

        <button
            class="border border-black p-2 my-3 rounded block"
            :class="{
                    'bg-white': submittable,
                    'bg-gray-300': ! submittable
                }"
            @click="submit"
            :disabled="! submittable"
        >
            Create Group
        </button>

    </div>

</template>
