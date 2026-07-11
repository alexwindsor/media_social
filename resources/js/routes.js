import { createWebHistory, createRouter } from 'vue-router'

const Register = () => import('./Pages/Auth/Register.vue')
const EditProfile = () => import('./Pages/Auth/EditProfile.vue')
const VerifyEmail = () => import('./Pages/Auth/VerifyEmail.vue')
const Login = () => import('./Pages/Auth/Login.vue')
const Logout = () => import('./Pages/Auth/Logout.vue')
const Profile = () => import('./Pages/Profile.vue')
const Shouts = () => import('./Pages/Shouts.vue')
const Notifications = () => import('./Pages/Notifications.vue')

const routes = [
    {
        path: '/',
        name: 'shouts',
        component: Shouts
    },
    {
        path: '/register',
        name: 'register',
        component: Register
    },
    {
        path: '/edit_profile',
        name: 'edit_profile',
        component: EditProfile
    },
    {
        path: '/login',
        name: 'login',
        component: Login
    },
    {
        path: '/logout',
        name: 'logout',
        component: Logout
    },
    {
        path: '/verify_email',
        name: 'verification.notice',
        component: VerifyEmail
    },
    {
        path: '/user/:username',
        name: 'profile',
        component: Profile
    },
    {
        path: '/shouts',
        name: 'feed',
        component: Shouts
    },
    {
        path: '/user/:username/shouts',
        name: 'user_shouts',
        component: Shouts
    },
    {
        path: '/user/:username/saved_shouts',
        name: 'savedShouts',
        component: Shouts
    },
    {
        path: '/notifications',
        name: 'notifications',
        component: Notifications
    },
]

const router = createRouter({
    history: createWebHistory(),
    routes,
})

export default router



// {
//     path: '/:pathMatch(.*)*',
//     name: 'NotFound',
//     component: NotFound,
// },




