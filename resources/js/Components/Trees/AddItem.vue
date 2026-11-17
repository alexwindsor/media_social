<script setup>

import { ref } from 'vue'
import { useBranchDisplayStore } from '@/Stores/BranchDisplay.js'

const emit = defineEmits(['closeAddItemBox'])

const props = defineProps({
    tree_id: {
        type: Number,
        required: true
    },
    parent_item_id: {
        type: Number,
        default: null
    }
})

const new_item_title = ref(null)
const new_item_content = ref(null)
const new_item_error = ref(null)

const branchDisplayStore = useBranchDisplayStore()

function addItem() {

    axios.post('/trees/add_item/', {
        tree_id: props.tree_id,
        items_id: props.parent_item_id,
        title: new_item_title.value,
        content: new_item_content.value
    }).then(response => {
        // add new item to the tree
        branchDisplayStore.insertNewItem(props.parent_item_id, {
            id: response.data,
            title: new_item_title.value
        })

        // reset the form
        new_item_title.value = new_item_content.value = new_item_error.value = null
        // jump to the new item
        branchDisplayStore.setSelectedItemId(response.data)
    }).catch(error => {
        if (error.response && error.response.status === 422) {
            new_item_error.value = error.response.data.errors
        }
    })

    // only needed for the UserHome component
    emit('closeAddItemBox')
}

function cancel() {
    new_item_title.value = new_item_content.value = new_item_error.value = null
    emit('closeAddItemBox')
}

</script>

<template>

    <!-- Add a new item -->
    <div class="m-1 bg-slate-400 mt-1 p-2 border rounded border-black w-fit">

        <div class="text-white font-bold mb-1">New item here:</div>

        <input
            type="text"
            ref="new_item_title_input_box"
            v-model="new_item_title"
            class="block"
            maxlength="128"
            @input="new_item_error = null"
        />

        <div class="text-red-500 text-xs">
            {{ new_item_error?.title?.[0] }}
        </div>

        <textarea
            class="text-base block mt-2"
            v-model="new_item_content"
            maxlength="1000"
        />

        <div class="text-red-500 text-xs">
            {{ new_item_error?.content?.[0] }}
        </div>

        <button
            type="button"
            class="bg-white px-1 mt-2 rounded"
            @click="addItem()"
            :class="{
                        'bg-white text-black' : new_item_title,
                        'bg-gray-300 text-gray-700' : ! new_item_title
                    }"
            :disabled="! new_item_title"
        >
            SAVE
        </button>

        <button
            type="button"
            class="bg-white px-1 mt-2 ml-1 rounded"
            @click="cancel"
        >
            CANCEL
        </button>
    </div>

</template>