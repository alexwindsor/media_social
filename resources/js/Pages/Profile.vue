<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Layout from '@/Pages/Layout.vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()
const auth = page.props.auth


defineProps({
    friends: {
        type: Object,
        required: true
    },
    following: {
        type: Object,
        required: true
    },
    followers: {
        type: Object,
        required: true
    },
    // blocked: {
    //     type: Object,
    //     required: true
    // },

})

</script>

<template>

    <Head title="mediaSocial | Profile" />

    <Layout title="mediaSocial | Profile">

        <div class="text-xl">
            These are your friends:
        </div>

        <div>

        </div>


        <div class="text-xl">
            These are who you are following:
        </div>

        <div>

        </div>


        <div class="text-xl">
            These are the people following you:
        </div>

        <div>

        </div>


        <div class="text-xl">
            These are people waiting for you to accept their friend request:
        </div>

        <div>

        </div>


        <div class="text-xl">
            These are people you are waiting for to accept your friend request:
        </div>

        <div>

        </div>


        <div class="text-xl">
            These are people that you have blocked:
        </div>

        <div>

        </div>






    </Layout>



</template>