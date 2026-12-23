/**
 * Delete tasks with a few seconds to undo. remove() hides the task at once
 * (filter lists with isHidden) and sends the DELETE only when the time is
 * up, when another task is deleted, or when the page is left; undo() in
 * the meantime simply shows it again. A failed delete shows it again too,
 * with an error.
 */
interface Pending {
  task: { id: number, code: string, title: string }
  timer: ReturnType<typeof setTimeout>
  onDeleted?: () => void
}

export function useUndoableDelete(seconds = 6) {
  const { request } = useApi()
  const pending = ref<Pending | null>(null)
  const hidden = ref(new Set<number>())
  const error = ref('')

  const isHidden = (id: number) => hidden.value.has(id)

  function setHidden(id: number, value: boolean) {
    const next = new Set(hidden.value)
    if (value) next.add(id)
    else next.delete(id)
    hidden.value = next
  }

  async function commit(p: Pending) {
    clearTimeout(p.timer)
    if (pending.value === p) pending.value = null
    try {
      // keepalive: still sent if this runs as the page is closed
      await request(`/tasks/${p.task.id}`, { method: 'DELETE', keepalive: true })
      p.onDeleted?.()
    } catch (e: any) {
      if (e?.statusCode === 404) return p.onDeleted?.() // already gone
      setHidden(p.task.id, false)
      error.value = e?.statusCode === 403
        ? `You can't delete “${p.task.title}”.`
        : `Couldn't delete “${p.task.title}”, so it's back. Please try again.`
    }
  }

  function remove(task: Pending['task'], { onDeleted }: { onDeleted?: () => void } = {}) {
    if (pending.value) commit(pending.value)
    error.value = ''
    setHidden(task.id, true)
    const p: Pending = { task, onDeleted, timer: setTimeout(() => commit(p), seconds * 1000) }
    pending.value = p
  }

  async function undo() {
    const p = pending.value
    if (!p) return
    clearTimeout(p.timer)
    pending.value = null
    setHidden(p.task.id, false)
    // Undo itself is going away: keep keyboard focus on the task
    await nextTick()
    if (focusIsNowhere() && !focusTask(p.task.id)) focusPage()
  }

  // Leaving the page (or closing the tab) finishes the delete straight away
  const flush = () => pending.value && commit(pending.value)
  onMounted(() => window.addEventListener('pagehide', flush))
  onBeforeUnmount(() => {
    window.removeEventListener('pagehide', flush)
    flush()
  })

  return { pending, error, isHidden, remove, undo }
}
