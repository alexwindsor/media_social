<script setup>
    import { Head, Link } from '@inertiajs/vue3';
    import Layout from '@/Pages/Layout.vue'
    import { usePage } from '@inertiajs/vue3'

    const page = usePage()
    const auth = page.props.auth

</script>

<template>

    <Head title="mediaSocial !" />

    <Layout title="mediaSocial !">

        Welcome to my website
        <span v-if="auth">
            <a :href="'user/' + auth.user?.username + '/shouts/'" class="font-bold underline">
                {{ auth.user?.username }}
            </a>.
        </span>

        <span v-else>. You are not logged in.</span>



    </Layout>



</template>