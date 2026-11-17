<script setup>
    import { Head, router, usePage } from '@inertiajs/vue3'
    import Layout from '@/Components/Layout.vue'
    import { computed, reactive, ref } from 'vue'
    import { useRoute } from 'vue-router'

    import { base_url } from '@/base_url.js'
    import UserNavigation from '@/Components/UserNavigation.vue'

    const auth = usePage().props.auth
    const route = useRoute()

    const props = defineProps({
        user: Object,
        errors: Object
    })

    const form = reactive({
        username: auth.user.username,
        email: auth.user.email,
        password: '',
        new_password: '',
        new_password_confirmation: '',
    })

    const user = ref(props.user)
    const saved_profile_text = ref(props.saved_profile_text)
    // const upload_errors = usePage().props.errors

    const show_email = computed(() => {
        if (user.value.show_email === 0) return 'no one'
        else if (user.value.show_email === 1) return 'friends only'
        else if (user.value.show_email === 2) return 'everyone'
    })

    const show_friends = computed(() => {
        if (user.value.show_friends === 0) return 'no one'
        else if (user.value.show_friends === 1) return 'friends only'
        else if (user.value.show_friends === 2) return 'everyone'
    })

    function updateProfile() {

        axios.put('update_profile_text', { 'text': user.value.text })

        saved_profile_text.value = user.value.text
    }


    function updatePrivacySettings(preference, value) {
        axios.put('update_user_preferences/user_preferences.' + preference, { 'value': value })
    }


    function submit() {
        router.put(base_url + 'update_profile', form)
    }

    function deleteAccount() {
        if (confirm('Are you sure you want to permanently delete your account?\n\nThis cannot be undone.')) {
            router.put(base_url + 'delete_account', { password: form.password })
        }
    }

    const just_registered = computed(() => 'just_registered' in route.query)
    const profileImageUrl = ref('/storage/profile_images/' + auth.user.username + '.jpg')
    const upload_errors = ref({})

    const uploadProfilePicture = async (event) => {

        const file = event.target.files[0]
        const formData = new FormData()

        formData.append('profile_picture', file)

        await axios.post('/upload_profile_picture', formData).then(() => {
            upload_errors.value = {}
        }).catch((error) => {
            upload_errors.value = error.response.data.errors
        })

        profileImageUrl.value = profileImageUrl.value + '?time=' + Date.now()
    }

</script>

<template>
    <Head title="mediaSocial | Edit Profile" />

    <Layout page="Edit Profile" :user="user">

        <UserNavigation
            :user="{ id: auth.user.id, username: auth.user.username, show_saves: 1 }"
            page="edit_profile"
        />


        <div
            v-if="just_registered"
            class="border border-black rounded p-3 bg-gray-300 mt-10 w-fit mx-auto"
        >
            Thanks for registering ! This is your profile settings page. Here you can upload a profile picture.
            <br>
            You can also adjust your privacy settings - take some time to see what options you have here.
        </div>

        <div class="mx-auto mt-16 w-2/3">

            <div class="text-2xl">Profile:</div>

            <div class="my-10 bg-gray-200 p-3 rounded">

                Upload a profile image :

                <br>

                    <input
                        type="file"
                        accept="image/*"
                        @change="uploadProfilePicture"
                        name="profile_picture"
                    />

                    <div v-if="upload_errors?.profile_picture" class="text-red-500">
                        {{ upload_errors.profile_picture[0] }}
                    </div>

                <img
                    class="m-3"
                    :src="profileImageUrl"
                    @error="$event.target.src='/storage/profile_images/generic.jpg'"
                >


            </div>


            <div>

                <textarea
                    class="block border-2 border-black rounded p-1 text-black m-2"
                    :class="{
                        'bg-gray-200': ! saved_profile_text !== user.text,
                        'bg-white': saved_profile_text !== user.text,
                    }"
                    v-model="user.text"
                    placeholder="....profile info"
                />

                <button
                    class="border-2 border-black rounded p-1 text-black m-2"
                    :class="{
                        'bg-gray-300': ! saved_profile_text !== user.text,
                        'bg-white': saved_profile_text !== user.text,
                    }"
                    @click="updateProfile"
                    :disabled="saved_profile_text === user.text"
                >
                    SAVE
                </button>

            </div>


            <div class="text-2xl mt-12 mb-4">Privacy settings:</div>

            <div class="grid grid-cols-4 gap-7">

                <div class="col-span-3">
                    Default level of privacy for shouts
                </div>

                <div>
                    <label class="m-2"><input
                        type="radio"
                        name="shouts_privacy_default"
                        v-model="user.shouts_privacy_default"
                        value="0"
                        @change="updatePrivacySettings('shouts_privacy_default', user.shouts_privacy_default)"
                    /> Private</label>
                    <label class="m-2"><input
                        type="radio"
                        name="shouts_privacy_default"
                        v-model="user.shouts_privacy_default"
                        value="1"
                        @change="updatePrivacySettings('shouts_privacy_default', user.shouts_privacy_default)"
                    /> Public</label>
                </div>

                <div class="col-span-3">
                    Show email address
                </div>

                <div>
                    <div class="text-sm">{{ show_email }}</div>
                    <input
                        type="range" min="0" max="2"
                        v-model.number="user.show_email"
                        @change="updatePrivacySettings('show_email', user.show_email)"
                    >
                </div>

                <div class="col-span-3">
                    Show profile to
                </div>

                <div>
                    <label class="m-2"><input
                        type="radio"
                        name="show_profile"
                        v-model="user.show_profile"
                        value="0"
                        @change="updatePrivacySettings('show_profile', user.show_profile)"
                    /> Friends only</label>
                    <label class="m-2"><input
                        type="radio"
                        name="show_profile"
                        v-model="user.show_profile"
                        value="1"
                        @change="updatePrivacySettings('show_profile', user.show_profile)"
                    /> Everyone</label>
                </div>

                <div class="col-span-3">
                    Show friends list
                </div>

                <div>
                    <div class="text-sm">{{ show_friends }}</div>
                    <input
                        type="range" min="0" max="2"
                        v-model.number="user.show_friends"
                        @change="updatePrivacySettings('show_friends', user.show_friends)"
                    >
                </div>

                <div class="col-span-3">
                    Show list of followers
                </div>

                <div>
                    <label class="m-2"><input
                        type="radio"
                        name="show_followers"
                        v-model="user.show_followers"
                        value="0"
                        @change="updatePrivacySettings('show_followers', user.show_followers)"
                    /> No</label>
                    <label class="m-2"><input
                        type="radio"
                        name="show_followers"
                        v-model="user.show_followers"
                        value="1"
                        @change="updatePrivacySettings('show_followers', user.show_followers)"
                    /> Yes</label>
                </div>

                <div class="col-span-3">
                    Show list of following
                </div>

                <div>
                    <label class="m-2"><input
                        type="radio"
                        name="show_following"
                        v-model="user.show_following"
                        value="0"
                        @change="updatePrivacySettings('show_following', user.show_following)"
                    /> No</label>
                    <label class="m-2"><input
                        type="radio"
                        name="show_following"
                        v-model="user.show_following"
                        value="1"
                        @change="updatePrivacySettings('show_following', user.show_following)"
                    /> Yes</label>
                </div>

                <div class="col-span-3">
                    Show saved shouts
                </div>

                <div>
                    <label class="m-2"><input
                        type="radio"
                        name="show_saves"
                        v-model="user.show_saves"
                        value="0"
                        @change="updatePrivacySettings('show_saves', user.show_saves)"
                    /> No</label>
                    <label class="m-2"><input
                        type="radio"
                        name="show_saves"
                        v-model="user.show_saves"
                        value="1"
                        @change="updatePrivacySettings('show_saves', user.show_saves)"
                    /> Yes</label>
                </div>
            </div>

            <div class="text-2xl mt-6">Account:</div>

            <div>
                <form @submit.prevent="submit(false)">
                    <div class="mb-3">
                        Username:
                        <br>
                        <input
                            type="text"
                            v-model="form.username"
                            class="block w-full border-2 border-black rounded p-1 text-black"
                            maxlength="32"
                            minlength="3"
                            required
                        >
                        <div v-if="errors.username" class="text-xs text-red-500">{{ errors.username }}</div>
                    </div>

                    <div class="mb-3">
                        Email:
                        <br>
                        <input
                            type="text"
                            v-model="form.email"
                            class="block w-full border-2 border-black rounded p-1 text-black"
                            maxlength="96"
                            minlength="3"
                            required
                        >
                        <div v-if="errors.email" class="text-xs text-red-500">{{ errors.email }}</div>
                    </div>

                    <div class="mb-3">
                        Password:
                        <br>
                        <input
                            type="password"
                            v-model="form.password"
                            class="block w-full border-2 border-black rounded p-1 text-black"
                            maxlength="32"
                            minlength="3"
                            required
                        >
                        <div v-if="errors.password" class="text-xs text-red-500">{{ errors.password }}</div>
                    </div>

                    <div class="mb-3">
                        New Password <span class="text-xs">(leave blank unless you are changing your password)</span>:
                        <br>
                        <input
                            type="password"
                            v-model="form.new_password"
                            class="block w-full border-2 border-black rounded p-1 text-black"
                            maxlength="32"
                            minlength="3"
                        >
                        <div v-if="errors.new_password && form.new_password_confirmation" class="text-xs text-red-500">{{ errors.new_password }}</div>
                    </div>

                    <div class="mb-3" v-if="form.new_password.length > 0">
                        Confirm New Password:
                        <br>
                        <input
                            type="password"
                            v-model="form.new_password_confirmation"
                            class="block w-full border-2 border-black rounded p-1 text-black"
                            maxlength="32"
                            minlength="3"
                        >
                        <div v-if="errors.new_password_confirmation" class="text-xs text-red-500"
                        >{{ errors.new_password_confirmation }}</div>
                    </div>

                    <button class="border-2 border-black rounded p-1 mt-2 text-black text-base sm:text-2xl" type="submit">
                        Update Profile
                    </button>

                    <button
                        type="button"
                        class="border-2 border-red-500 rounded p-1 mt-2 ml-5 text-red-500 text-base sm:text-2xl"
                        @click="deleteAccount(true)"
                    >
                        Delete Account
                    </button>
                </form>
            </div>
        </div>


    </Layout>
</template>
