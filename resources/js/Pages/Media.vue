<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { computed, onMounted, ref, toRaw } from 'vue'
import Layout from '@/Components/Layout.vue'
import UserNavigation from '@/Components/UserNavigation.vue'

import { base_url } from '@/base_url.js'
const auth = usePage().props.auth


const props = defineProps({
    username: {
        type: String,
        required: true
    },
})

</script>

<template>

    <Head title="mediaSocial | Media" />

    <Layout title="mediaSocial | Trees" page="media">

        <!--
        <UserNavigation
            :user="userStore.user"
            page="trees"
        />
        -->

        <div>

            {{ username }}'s media page


        </div>

    </Layout>
</template>
