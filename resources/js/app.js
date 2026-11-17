import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import router from './routes.js'
import { createPinia } from 'pinia'
import Vue3linkify from 'vue-3-linkify'


import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

window.Pusher = Pusher

window.Echo = new Echo({
    broadcaster: 'reverb',

    key: import.meta.env.VITE_REVERB_APP_KEY,

    wsHost: import.meta.env.VITE_REVERB_HOST,

    wsPort: import.meta.env.VITE_REVERB_PORT,

    wssPort: import.meta.env.VITE_REVERB_PORT,

    forceTLS: false,

    enabledTransports: ['ws', 'wss']
})



// import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'

// cut and pasted from bootstrap
import axios from 'axios';
window.axios = axios;
window.axios.defaults.baseURL = '/api/'
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
// ---

// const base_url = import.meta.env.VITE_SERVER_SUBDIR
createInertiaApp({
  resolve: name => {
    const pages = import.meta.glob('./Pages/**/*.vue', { eager: true })
    return pages[`./Pages/${name}.vue`]
  },
  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
        .use(plugin)
        .use(router)
        .use(createPinia())
        .use(Vue3linkify)
      .mount(el)
  },
})



/*
createInertiaApp({
    resolve: name => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/!**!/!*.vue')),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el)
    },
})
*/


