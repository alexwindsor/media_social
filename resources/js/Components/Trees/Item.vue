<script setup>

import { ref, computed, onMounted, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { storeToRefs } from 'pinia'

import Item from '@/Components/Trees/Item.vue'
import AddItem from '@/Components/Trees/AddItem.vue'

import { useBranchDisplayStore } from '@/Stores/BranchDisplay.js'

const props = defineProps({
    item: {
        type: Object,
        required: true
    },
    level: {
        type: Number,
        required: true
    },
})

const item = ref(props.item)
const branchDisplayStore = useBranchDisplayStore()
const { content_for_newly_selected } = storeToRefs(branchDisplayStore);


const children = computed(() => {
    return branchDisplayStore.getChildren(item.value.id)
})

const edit_mode = ref(false) // toggle edit box
const add_child = ref(false) // toggle add child component

// form for editing the item
const form = useForm({
    item_title: item.value.title,
    item_content: null
})

// get the content of the item if it is the currently selected item
const selected_item = computed(() => {
    return branchDisplayStore.selected_item_id === item.value.id
})

onMounted(() => {
    getContent()
})

function getContent() {
    if (selected_item.value && ! content_for_newly_selected.value) {
        axios.get('/trees/get_item/' + item.value.id).then(response => {
            item.value.content = form.item_content = response.data.content
        })
    }
    else if (selected_item.value && content_for_newly_selected.value) {
        item.value.content = content_for_newly_selected.value
        branchDisplayStore.content_for_newly_selected.value = null
    }
}


function editItem() {
    axios.post('/trees/edit_item/' + item.value.id, {
        title: form.item_title,
        content: form.item_content
    }).then(() => {
        item.value.title = form.item_title
        item.value.content = form.item_content
        edit_mode.value = false
        branchDisplayStore.updateEditedItem(item.value.id, item.value.title) // not necessary
    }).catch(error => {
        if (error.response && error.response.status === 422) {
            form.errors = error.response.data.errors
        }
    })
}

function resetForm() {

    edit_mode.value = false

    // item.value.title = form.item_title
    // item.value.content = form.item_content

    form.item_title = item.value.title
    form.item_content = item.value.content

}

// in case the user clicks to add a child, then clicks away onto another item, we need to remove this item's add child box
watch(selected_item, () => {
    if (! selected_item.value) add_child.value = false
    getContent()
})

</script>

<template>
    <div class="ml-32">
        <form @submit.prevent="editItem">
            <!-- item div -->
            <div
                class="m-1 p-2 border rounded border-black w-fit"
                :class="{'bg-gray-200': selected_item }"
            >

                <div
                    v-if="! selected_item"
                    class="cursor-pointer"
                    @click="branchDisplayStore.setSelectedItemId(item.id)"
                >
                    {{ item.title }}
                </div>

                <div v-else>
                    <input
                        v-if="edit_mode"
                        type="text"
                        class="block"
                        v-model="form.item_title"
                        maxlength="128"
                    />
                    <div
                        v-if="edit_mode && form.errors.title?.length"
                        class="text-red-500 text-xs"
                    >
                        {{ form.errors.title[0] }}
                    </div>

                    <div v-if="! edit_mode" class="text-4xl">
                        {{ item.title }}
                    </div>

                    <div class="text-xs mt-3">
                        <span
                            class="hover:underline cursor-pointer"
                            @click="branchDisplayStore.selected_item_id = null"
                        >
                            collapse
                        </span>
                        <!--
                        <span class="hover:underline cursor-pointer">forward one</span> |
                        <span class="hover:underline cursor-pointer">forward all</span> |
                        <span class="hover:underline cursor-pointer">back one</span> |
                        <span class="hover:underline cursor-pointer">back all</span>
                        -->
                    </div>

                    <div v-if="! edit_mode" class="text-base mt-3 whitespace-pre-line">
                        {{ item.content }}
                    </div>

                    <textarea
                        v-if="edit_mode"
                        class="text-base block mt-2"
                        maxlength="1000"
                        v-model="form.item_content"
                    />

                    <div v-if="edit_mode">
                        <button
                            type="submit"
                            class="px-1 mt-2 rounded"
                            :class="{
                                'bg-white text-black' : form.item_title,
                                'bg-gray-300 text-gray-700' : ! form.item_title
                            }"
                            :disabled="! form.item_title"
                        >
                            SAVE
                        </button>

                        <button
                            type="button"
                            class="bg-white px-1 mt-2 ml-1 rounded"
                            @click="resetForm"
                        >
                            CANCEL
                        </button>
                    </div>

                    <div class="flex text-xs mt-3" v-if="! edit_mode">
                        <button
                            type="button"
                            class="hover:underline mx-2"
                            @click="edit_mode = ! edit_mode"
                        >
                            {{ edit_mode ? 'cancel' : 'edit' }}
                        </button> |
                        <button
                            type="button"
                            class="hover:underline mx-2"
                            @click="add_child = ! add_child"
                        >
                            {{ add_child ? 'cancel' : 'add child' }}
                        </button> |
                        <button
                            type="button"
                            class="hover:underline mx-2"
                            @click="branchDisplayStore.deleteItem(item)"
                        >
                            delete (including children)
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <div v-for="child in children">
            <Item
                :key="child.id"
                :item="{
                    id: child.id,
                    title: child.title
                    }"
                :level="level + 1"
            />
        </div>

        <AddItem
            v-if="add_child"
            class="ml-32"
            :parent_item_id="item.id"
            :tree_id="branchDisplayStore.base_tree.id"
            @close-add-item-box="add_child = false"
        />

    </div>

</template>