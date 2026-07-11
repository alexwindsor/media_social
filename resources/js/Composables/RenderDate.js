import dayjs from 'dayjs'
import relativeTime from 'dayjs/plugin/relativeTime.js'

export function useRenderDate() {

    dayjs.extend(relativeTime)

    function renderDate(date) {

        if (dayjs(date).isBefore(dayjs().subtract(1, 'week'))) {
            return dayjs(date).format("DD MMM YYYY [at] HH:mm")
        }
        else return dayjs(date).toNow(true) + ' ago'

    }

    return {
        renderDate: renderDate,
    }
}