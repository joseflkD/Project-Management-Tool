/**
 * What teammates did that you should know about, for the bell. Checks once a
 * minute while the tab is showing, and when you come back to it.
 */
const CHECK_EVERY = 60_000
const FRESH_FOR = 10_000

export function useNotifications() {
  const { request } = useApi()
  const items = ref<any[] | null>(null) // null until the first answer
  const unread = ref(0)
  const failed = ref(false)
  let checkedAt = 0
  let latest = 0 // answers from before a newer check or change are ignored

  async function refresh() {
    const id = ++latest
    checkedAt = Date.now()
    try {
      const result: any = await request('/notifications')
      if (id !== latest) return
      items.value = result.data
      unread.value = result.unread
      failed.value = false
    } catch {
      if (id === latest) failed.value = true // keep what's there; the next check may work
    }
  }

  // Shown straight away; if saving fails, the next check puts it back
  async function markRead(item: any) {
    if (item.read) return
    latest++
    item.read = true
    unread.value = Math.max(0, unread.value - 1)
    await request(`/notifications/${item.id}/read`, { method: 'POST' }).catch(() => {})
  }

  async function markAllRead() {
    const upTo = items.value?.[0]?.id
    if (!upTo) return
    latest++
    items.value!.forEach((i) => { i.read = true })
    unread.value = 0
    await request('/notifications/read-all', { method: 'POST', body: { up_to: upTo } }).catch(() => {})
    await refresh()
  }

  const showing = () => document.visibilityState === 'visible'
  const onVisible = () => { if (showing() && Date.now() - checkedAt > FRESH_FOR) refresh() }
  let timer: ReturnType<typeof setInterval> | undefined
  onMounted(() => {
    refresh()
    timer = setInterval(() => { if (showing()) refresh() }, CHECK_EVERY)
    document.addEventListener('visibilitychange', onVisible)
  })
  onBeforeUnmount(() => {
    clearInterval(timer)
    document.removeEventListener('visibilitychange', onVisible)
  })

  return { items, unread, failed, refresh, markRead, markAllRead }
}
