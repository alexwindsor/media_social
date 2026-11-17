import { createWebHistory, createRouter } from 'vue-router'

const Register = () => import('./Pages/Auth/Register.vue')
const EditProfile = () => import('./Pages/Auth/EditProfile.vue')
const VerifyEmail = () => import('./Pages/Auth/VerifyEmail.vue')
const Login = () => import('./Pages/Auth/Login.vue')
const Logout = () => import('./Pages/Auth/Logout.vue')
const Profile = () => import('./Pages/Profile.vue')
const Shouts = () => import('./Pages/Shouts.vue')
const Notifications = () => import('./Pages/Notifications.vue')
const Messages = () => import('./Pages/Messages.vue')
const Trees = () => import('./Pages/Trees.vue')
const Media = () => import('./Pages/Media.vue')
const Groups = () => import('./Pages/Groups.vue')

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
    {
        path: '/messages',
        name: 'messages',
        component: Messages
    },
    {
        path: '/messages/:username',
        name: 'conversation',
        component: Messages
    },
    {
        path: '/user/:username/trees',
        name: 'trees',
        component: Trees
    },
    {
        path: '/user/:username/trees/:slug',
        name: 'tree',
        component: Trees
    },
    {
        path: '/user/:username/trees/:slug/:tree_item_id',
        name: 'tree_item',
        component: Trees
    },
    {
        path: '/user/:username/media',
        name: 'media',
        component: Media
    },
    {
        path: '/groups',
        name: 'groups',
        component: Groups
    },
    {
        path: '/groups/:name',
        name: 'group',
        component: Shouts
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




