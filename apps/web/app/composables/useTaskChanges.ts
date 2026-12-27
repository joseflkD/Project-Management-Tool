import type { Ref } from 'vue'

interface Finished { task: any, was: string }

/**
 * Change tasks right in a list: shown at once, saved, and put back with a
 * message if saving fails. Tasks marked done can be undone for a few seconds
 * after the last one (`finished`, shown by UndoNotice): all of them together.
 * `reload` runs once everything is saved. `list` is the page's own tasks,
 * reactive all the way down (useFetch with deep: true); an undone task goes
 * back into it if a reload has dropped it meanwhile.
 */
export function useTaskChanges(reload: () => unknown, list: () => any[]) {
  const { request } = useApi()
  const { user } = useAuth()
  const saving: Ref<Set<number>> = ref(new Set())
  const error = ref('')
  const finished = ref<Finished[]>([])
  const inFlight = new Map<number, Promise<boolean>>() // the latest save of each task
  let running = 0
  let needsReload = false
  let timer: ReturnType<typeof setTimeout>

  function setSaving(id: number, on: boolean) {
    const next = new Set(saving.value)
    if (on) next.add(id)
    else next.delete(id)
    saving.value = next
  }

  async function change(task: any, fields: Record<string, any>) {
    const before = { status: task.status, priority: task.priority, assignee: task.assignee, due_on: task.due_on }
    const { assignee_id, due_date, ...rest } = fields
    const show = () => {
      Object.assign(task, rest)
      if ('due_date' in fields) task.due_on = due_date
      if ('assignee_id' in fields) task.assignee = assignee_id && user.value ? { id: user.value.id, name: user.value.name } : null
    }
    show()
    if (fields.status) forgetFinished(task.id)
    if (fields.status === 'done' && before.status !== 'done') {
      finished.value = [...finished.value, { task, was: before.status }]
      clearTimeout(timer)
      timer = setTimeout(expire, 8000)
    }
    error.value = ''
    setSaving(task.id, true)
    running++
    // A new date or stage can move its row to another group: keep focus on it
    if (document.activeElement !== document.body && ('due_date' in fields || (fields.status && fields.status !== 'done'))) {
      nextTick(() => { if (document.activeElement === document.body) focusTask(task.id) })
    }

    // One save at a time for each task, so a quick undo can't arrive first
    const earlier = inFlight.get(task.id)
    const saved = (async () => {
      if (earlier) {
        await earlier
        show()
      }
      try {
        Object.assign(task, await request(`/tasks/${task.id}`, { method: 'PATCH', body: fields }))
        needsReload = true
        return true
      } catch (e: any) {
        Object.assign(task, before)
        forgetFinished(task.id)
        error.value = e?.statusCode === 403
          ? `You can't change “${task.title}” any more. Your access to its project has changed.`
          : `Couldn't save “${task.title}”. Please try again.`
        return false
      }
    })()
    inFlight.set(task.id, saved)
    const ok = await saved
    if (inFlight.get(task.id) === saved) {
      inFlight.delete(task.id)
      setSaving(task.id, false)
    }
    // Reloading while another change is being saved would show its old state
    if (--running === 0 && needsReload) {
      needsReload = false
      await reload()
    }
    return ok
  }

  function forgetFinished(id: number) {
    if (finished.value.some(f => f.task.id === id)) finished.value = finished.value.filter(f => f.task.id !== id)
  }
  // Its Undo button may have keyboard focus: leave that on the page, not nowhere
  async function expire() {
    finished.value = []
    await nextTick()
    setTimeout(() => { if (document.activeElement === document.body) focusPage() }, 450)
  }

  async function undoFinish() {
    const undone = finished.value
    if (!undone.length) return
    clearTimeout(timer)
    finished.value = []
    const saved = undone.map(({ task, was }) => {
      let t = list().find(x => x.id === task.id)
      if (!t) {
        list().push(task)
        t = list().find(x => x.id === task.id) // the reactive one
      }
      return change(t, { status: was })
    })
    const first = undone[0].task.id
    await nextTick()
    focusTask(first)
    await Promise.all(saved)
    await nextTick()
    // A reload already under way can take the row away for a moment
    if (!finished.value.length && focusIsNowhere() && !focusTask(first)) focusPage()
  }
  onBeforeUnmount(() => clearTimeout(timer))

  return { saving, error, finished, change, undoFinish, forgetFinished }
}
