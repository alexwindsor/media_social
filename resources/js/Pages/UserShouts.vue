<script setup>
import { ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import Layout from '@/Pages/Layout.vue'
import { usePage } from '@inertiajs/vue3'
import ShoutBox from '@/Components/Shouts/ShoutBox.vue'
import Shout from '@/Components/Shouts/Shout.vue'

const props = defineProps({
    user: {
        type: Object,
        required: true
    },
    shouts: {
        type: Object,
        required: true
    }
})

const shouts = ref(props.shouts)
const page = usePage()
const auth = page.props.auth

</script>

<template>

    <Head :title="'Shouts from ' + auth.user.username + ' | mediaSocial'" />

    <Layout :title="'Shouts from ' + auth.user.username" :user="auth.user">

        <ShoutBox
            v-if="user.id === auth.user.id"
            @add-shout="shouts.unshift($event)"
        />


        <Shout
            v-for="shout in shouts" :shout="shout" :username="user.username"
            @delete-shout="shouts = shouts.filter(item => item.id !== shout.id)"
        />

    </Layout>

</template>