import { ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { defineStore } from 'pinia'
import axios from "axios";

export const useNotificationsStore = defineStore('notifications', () => {

    const auth = usePage().props.auth

    const count = ref(auth.user.notifications_count)

    const notifications = ref([])

    function getNotifications(which) {
        // which = all, unread or first_unread

        axios.get('/notifications/' + which).then((result) => {

            // if we get a broadcast that a new notification has been received then just get that first one
            if (which === 'first_unread') {
                notifications.value = [result.data, ...notifications.value]
            }
            // if we get a broadcast to decrement the unread notifications count because unread notifications in the database were deleted
            // then just get all of them again because we don't know which were deleted
            else notifications.value = result.data

            // get count value to 0 because they are now being shown in the notifications page
            // notifications.value = notifications.value.map(
            //     notification => ({...notification, unread: true})
            // )
            count.value = 0

        })
    }

    function markAsUnread(id) {
        const notification = notifications.value.find(notification => notification.id === id)
        if (notification) notification.unread = true
    }

    function markAllAsUnread() {
        axios.get('/notifications/markAllNotificationsAsRead').then(() => {
            count.value = 0
        })
    }

    function deleteNotification(id) {
        notifications.value = notifications.value.filter(
            notification => notification.id !== id
        );
    }

    return {
        count, notifications, getNotifications, markAsUnread, markAllAsUnread, deleteNotification
    }

})