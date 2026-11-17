<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed, onMounted, ref, toRaw } from 'vue'
import Layout from '@/Components/Layout.vue'
import UserNavigation from '@/Components/UserNavigation.vue'
import Item from '@/Components/Trees/Item.vue'
import AddItem from '@/Components/Trees/AddItem.vue'

import { base_url } from '@/base_url.js'
const auth = usePage().props.auth
import { useUserStore } from '@/Stores/User.js'
import { useBranchDisplayStore } from '@/Stores/BranchDisplay.js'

const userStore = useUserStore()
const branchDisplayStore = useBranchDisplayStore()

const props = defineProps({
    user: {
        type: Object,
        required: true
    },
    trees: {
        type: Array,
        required: true
    },
    base_tree: {
        type: Object,
        default: null
    },
    tree_item_id: {
        type: Number,
        default: null
    }
})


userStore.user = props.user
userStore.own_page = props.user.id === auth?.user?.id


const trees = ref(props.trees)

if (props.base_tree) {
    branchDisplayStore.base_tree = {
        ...structuredClone(toRaw(props.base_tree)),
        private: Boolean(props.base_tree?.private)
    }
    branchDisplayStore.getTree(props.tree_item_id)
}


const new_tree = ref({'id': null, 'name': '', slug: '', private: false})

const valid_new_tree = computed(() => {
    if (new_tree.value.name.length < 1) return false
    return /^[A-Za-z0-9_]+$/.test(new_tree.value.slug);
})

const valid_tree = computed(() => {
    if (branchDisplayStore.base_tree?.name?.length < 1) return false
    return /^[A-Za-z0-9_]+$/.test(branchDisplayStore.base_tree?.slug);
})

const tree_edited = computed(() => {
    return branchDisplayStore.base_tree?.name !== props.base_tree?.name ||
        branchDisplayStore.base_tree?.slug !== props.base_tree?.slug ||
        branchDisplayStore.base_tree?.private !== Boolean(props.base_tree?.private)
})

const showHideNewItemBox = ref(false)

function makeNewTree() {

    axios.post('/trees/create', { new_tree: new_tree.value })
        .then((response) => {
            trees.value.push(
                {
                    'id': response.data,
                    'name': new_tree.value.name,
                    'slug': new_tree.value.slug,
                    'private': new_tree.value.private
                })

            router.visit('/user/' + auth.user.username + '/trees/' + new_tree.value.slug, {
                only: ['tree'],
                preserveScroll: true
            })

    })

}



function update() {

        axios.post('trees/update', {
            tree_id: branchDisplayStore.base_tree.id,
            name: branchDisplayStore.base_tree.name,
            slug: branchDisplayStore.base_tree.slug,
            private: branchDisplayStore.base_tree.private
        }).then(() => {

            tree_edited.value = false

            router.visit('/user/' + userStore.user.username + '/trees/' + branchDisplayStore.base_tree.slug, {
                only: ['trees', 'base_tree'],
                preserveScroll: true
            })
        })
}

function deleteTree() {

        axios.post('trees/delete', {
            tree_id: branchDisplayStore.base_tree.id
        }).then(() => {

            router.visit('/user/' + userStore.user.username + '/trees/', {
                only: ['trees', 'base_tree'],
                preserveScroll: true
            })

        })

}

function close_tree() {

    branchDisplayStore.base_tree = null

    router.visit('/user/' + userStore.user.username + '/trees/', {
        preserveScroll: true
    })

}


</script>

<template>

    <Head title="mediaSocial | Trees" />

    <Layout title="mediaSocial | Trees" page="trees">

        <UserNavigation
            :user="userStore.user"
            page="trees"
        />

        <div class="grid grid-cols-6">

            <div class="col-span-1 m-7 bg-green-200 p-4 rounded w-fit">

                <div v-if="trees.length">
                    <div
                        v-for="tree in trees"
                    >
                        <Link
                            :href="base_url + 'user/' + userStore.user.username + '/trees/' + tree.slug"
                            :preserve-scroll="true"
                            class="block bg-white text-black rounded p-1 m-1"
                            @click="branchDisplayStore.tree = []"
                        >
                            {{ tree.name }}
                        </Link>
                    </div>
                </div>

                <div v-else class="col-span-1">
                    no trees found
                </div>

                <div
                    v-if="userStore.own_page && ! base_tree"
                    class="mt-5"
                >

                    Start a new tree:

                    <label class="block mt-2">
                        Name of tree:
                        <input type="text" v-model="new_tree.name" maxlength="24" required>
                    </label>

                    <label class="block mt-2">
                        'Label' of tree:
                        <div class="text-xs p-1">
                            This is to go into the url, eg. /user/{{ auth.user?.username }}/trees/my_new_tree, so you cannot have spaces, just letters, numbers and underscores
                        </div>
                        <input type="text" v-model="new_tree.slug" maxlength="16" required>

                    </label>

                    <label class="block mt-2">
                        Visible to friends only?

                        <input type="checkbox" v-model="new_tree.private" class="block m-1">

                    </label>

                    <button
                        class="border border-black rounded text-black block mx-auto mt-3 p-1"
                        :class="{
                            'bg-white' : valid_new_tree,
                            'bg-gray-300' : ! valid_new_tree,
                        }"
                        @click="makeNewTree"
                        :disabled="! valid_new_tree"
                    >
                        Create
                    </button>
                </div>
            </div>

            <div v-if="branchDisplayStore.base_tree" class="col-span-5 bg-purple-300">

                <button
                    @click="close_tree"
                    class="block text-3xl m-3"
                >
                    X
                </button>

                <div class="text-2xl">
                    {{ branchDisplayStore.base_tree.name }}
                </div>

                <div v-if="userStore.own_page" class="m-5">

                    <div class="mb-3">
                        <input
                            type="text"
                            v-model="branchDisplayStore.base_tree.name"
                            maxlength="24"
                            @input="tree_edited = true"
                        >
                    </div>

                    <div class="mb-3">
                        <input
                            type="text"
                            v-model="branchDisplayStore.base_tree.slug"
                            maxlength="24"
                            @input="tree_edited = true"
                        >
                    </div>

                    <div class="mb-3">
                        <label>
                            Show to friends only?
                            <input
                                type="checkbox"
                                v-model="branchDisplayStore.base_tree.private"
                                @input="tree_edited = true"
                            >
                        </label>
                    </div>

                    <div class="mb-3">
                        <button
                            class="rounded border border-black ml-3 px-2"
                            :class="{
                                    'bg-white': tree_edited && valid_tree,
                                    'bg-gray-300': ! (tree_edited && valid_tree)
                                }"
                            @click="update()"
                            :disabled="! (tree_edited && valid_tree)"
                        >
                            update
                        </button>

                        <button
                            class="rounded border border-black ml-3 px-2"
                            @click="branchDisplayStore.base_tree.slug = props.base_tree.slug; branchDisplayStore.base_tree.name = props.base_tree.name; branchDisplayStore.base_tree.private = props.base_tree.private"
                            :class="{
                                    'bg-white': tree_edited,
                                    'bg-gray-300': ! tree_edited
                                }"
                            :disabled="! tree_edited"
                        >
                            cancel
                        </button>

                        <button
                            class="ml-3 px-1 bg-red-500 text-white rounded border border-black"
                            @click="deleteTree"
                        >
                            delete
                        </button>
                    </div>





                </div>


                <div v-if="branchDisplayStore.tree">
                    <!-- recursive display of items tree -->
                    <div v-for="item in branchDisplayStore.tree">
                        <Item
                            :key="item.id"
                            :item="{ id: item.id, title: item.title }"
                            :level="0"
                        />
                    </div>
                </div>




                <div v-if="userStore.own_page" class="m-5">
                    <div class="mb-3">
                        <button
                            type="button"
                            class="hover:underline mx-2"
                            @click="showHideNewItemBox = ! showHideNewItemBox"
                        >
                            {{ showHideNewItemBox ? 'cancel' : 'add child' }}
                        </button>

                        <AddItem
                            :tree_id="base_tree.id"
                            v-if="showHideNewItemBox"
                            @close-add-item-box="showHideNewItemBox = false"
                        />
                    </div>
                </div>

            </div>

        </div>

    </Layout>
</template>
