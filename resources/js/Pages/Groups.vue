<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { base_url } from '@/base_url.js'
import { watch, onMounted, ref, toRaw } from 'vue'
import Layout from '@/Components/Layout.vue'
import AddGroup from '@/Components/Shouts/AddGroup.vue'
import { useGroupsStore } from '@/Stores/Groups.js'

const auth = usePage().props.auth
const groupsStore = useGroupsStore()

const toggle_new_group = ref(false)
const group_name_search = ref(null)
const found_groups = ref([])

const props = defineProps({
    groups: {
        type: Object,
        required: true
    },
    group_invites: {
        type: Object,
        required: true
    }
})

groupsStore.groups = props.groups
groupsStore.group_invites = props.group_invites

function search() {

    if (group_name_search.value.length < 3) {
        found_groups.value = []
        return
    }

    // first search the groups the user is a member of
    found_groups.value = groupsStore.groups.filter(group => {
        return group.name.includes(group_name_search.value)
    })

    axios.post('groups/search', { group_name_search: group_name_search.value })
        .then((response) => {
            found_groups.value.push(...response.data)
        })
}





watch(() => props.groups, (value) => {
    groupsStore.groups = value
})

watch(() => props.group_invites, (value) => {
    groupsStore.group_invites = value
})

onMounted(() => {
    router.reload({
        only: ['groups', 'group_invites'],
    })
})

</script>

<template>

    <Head title="mediaSocial | Groups" />

    <Layout title="mediaSocial | Groups" page="groups">

        <!-- search groups -->
        <div class="m-5 p-5 rounded bg-gray-200">

            <div class="text-xl">
                Search for a public group :
            </div>

            <input
                type="text"
                class="border border-black rounded p-1 m-3"
                v-model="group_name_search"
                @input="search"
            />

            <div v-if="found_groups">

                <div
                    v-for="group in found_groups"
                    :key="group.id"
                    class="mt-5"
                >
                    <Link
                        class="font-bold"
                        :href="base_url + 'groups/' + group.name.toLowerCase().replace(/ /g, '_')"
                    >
                        {{ group.name }}
                    </Link>
                    <div class="text-xs">{{ group.description }}</div>

                    <div v-if="group.role">
                        You are {{ group.role }} of this {{ group.private ? 'private' : 'public' }} group
                    </div>

                </div>

            </div>
        </div>

        <button
            v-if="auth.user"
            class="py-2 px-6 rounded border border-black"
            @click="toggle_new_group = ! toggle_new_group"
        >
            {{ toggle_new_group ? 'hide' : 'Make New Group' }}
        </button>

        <AddGroup v-if="toggle_new_group" />

        <!-- group invites -->
        <div v-if="groupsStore.group_invites.length">
            <div class="text-xl mt-8">Group Invites ({{ groupsStore.group_invites.length }}) :</div>
            <div
                v-for="invite in groupsStore.group_invites"
                :key="invite.name"
                class="border border-black bg-yellow-300 p-2 m-2 rounded"
            >
                <Link
                    :href="base_url + 'user/' + invite.username + '/shouts'"
                    class="font-bold underline"
                >
                    {{ invite.username }}
                </Link> invited you to join the {{ invite.private === 1 ? 'private' : 'public' }}
                <Link
                    v-if="invite.private === 0"
                    :href="base_url + 'groups/' + invite.name"
                    class="font-bold underline"
                >
                    {{ invite.name }}
                </Link>
                <b v-else>{{ invite.name }}</b>
                group

                <div class="text-sm">
                    {{ invite.description }}
                </div>

                <button
                    class="py-2 px-6 m-2 rounded border border-black"
                    @click="groupsStore.acceptInvite(invite)"
                >
                    Join
                </button>

                <button
                    class="py-2 px-6 m-2 rounded border border-black"
                    @click="groupsStore.deleteInvite(invite.id)"
                >
                    Delete invite
                </button>


            </div>
        </div>



        <!-- your groups -->

        <div v-if="! groups.length">
            You are not a member of any groups
        </div>

        <div
            v-else
            class="mt-5"
        >
            <div class="text-xl">Your groups:</div>

            <div
                v-for="group in groups"
                :key="group.id"
                class="mt-5"
            >

                <Link
                    class="font-bold"
                    :href="base_url + 'groups/' + group.name.toLowerCase().replace(/ /g, '_')"
                >
                    {{ group.name }}
                </Link>
                ({{ group.private ? 'private' : 'public' }}) - you are {{ group.role }}
                <div class="text-xs">{{ group.description }}</div>


            </div>

        </div>


        <!--


        -->




    </Layout>
</template>
