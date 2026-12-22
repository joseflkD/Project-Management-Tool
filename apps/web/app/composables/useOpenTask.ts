import type { Ref } from 'vue'

/**
 * The task open beside a list (TaskPanel). Follows the list as it reloads,
 * and gives keyboard focus back to the task's row when it closes.
 */
export function useOpenTask(tasks: Ref<any[]>) {
  const task = ref<any>(null)

  watch(tasks, (list) => {
    const now = task.value && list.find(t => t.id === task.value.id)
    if (now) task.value = now
  })

  const open = (t: any) => { task.value = t }
  async function close({ refocus = true } = {}) {
    const id = task.value?.id
    task.value = null
    if (!id || !refocus) return
    await nextTick()
    document.querySelector<HTMLElement>(`[data-task-id="${id}"] .task-open`)?.focus()
  }

  return { task, open, close }
}
