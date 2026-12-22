import type { Ref } from 'vue'

/**
 * Change tasks right in a list: shown at once, saved, and put back with a
 * message if saving fails. Marking a task done can be undone for a few
 * seconds (`finished`, shown by UndoNotice). `reload` runs after each save.
 * The list must be reactive all the way down (useFetch with deep: true).
 */
export function useTaskChanges(reload: (fields: Record<string, any>) => unknown) {
  const { request } = useApi()
  const { user } = useAuth()
  const saving: Ref<Set<number>> = ref(new Set())
  const error = ref('')
  const finished = ref<{ task: any, was: string } | null>(null)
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
    Object.assign(task, rest)
    if ('due_date' in fields) task.due_on = due_date
    if ('assignee_id' in fields) task.assignee = assignee_id && user.value ? { id: user.value.id, name: user.value.name } : null
    if (fields.status) dismiss()
    if (fields.status === 'done' && before.status !== 'done') {
      finished.value = { task, was: before.status }
      timer = setTimeout(expire, 8000)
    }
    error.value = ''
    setSaving(task.id, true)
    try {
      Object.assign(task, await request(`/tasks/${task.id}`, { method: 'PATCH', body: fields }))
      await reload(fields)
      return true
    } catch (e: any) {
      Object.assign(task, before)
      if (finished.value?.task.id === task.id) dismiss()
      error.value = e?.statusCode === 403
        ? `You're not on ${task.code}'s project any more, so it can't be changed.`
        : `Couldn't change ${task.code}. Please try again.`
      return false
    } finally {
      setSaving(task.id, false)
    }
  }

  function dismiss() {
    clearTimeout(timer)
    finished.value = null
  }
  // Its Undo button may have keyboard focus: leave that on the page, not nowhere
  async function expire() {
    dismiss()
    await nextTick()
    setTimeout(() => { if (document.activeElement === document.body) document.getElementById('main')?.focus({ preventScroll: true }) }, 450)
  }

  async function undoFinish() {
    const f = finished.value
    if (!f) return
    dismiss()
    const saved = change(f.task, { status: f.was }) // back in the list at once
    await nextTick()
    document.querySelector<HTMLElement>(`[data-task-id="${f.task.id}"] button`)?.focus()
    await saved
  }
  onBeforeUnmount(() => clearTimeout(timer))

  return { saving, error, finished, change, undoFinish, dismissFinished: dismiss }
}
