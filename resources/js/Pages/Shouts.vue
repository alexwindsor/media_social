<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Layout from '@/Pages/Layout.vue'
import { usePage } from '@inertiajs/vue3'
import ShoutBox from '@/Components/Shouts/ShoutBox.vue'
import Shout from '@/Components/Shouts/Shout.vue'

defineProps({
    shouts: {
        type: Object,
        required: true
    }
})

const page = usePage()
const auth = page.props.auth



</script>

<template>

    <Layout page="Shouts | mediaSocial" :user="auth.user">

        <ShoutBox
            v-if="auth.user"
            @add-shout="shouts.unshift($event)"
        />

        <!--
        <pre>
        {{ shouts }}
        </pre>
        -->


        <div v-for="shout in shouts.data" :key="shout.id">
            <Shout
                :shout="shout"
                :username="shout.username"
                @delete-shout="shouts = shouts.filter(item => item.id !== shout.id)"
            />
        </div>


    </Layout>

    <Head title="HOME | Laravel 10, Vue3, Inertia 1.0 template" />

</template>