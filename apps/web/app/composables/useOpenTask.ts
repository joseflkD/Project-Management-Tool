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

  // Unsaved changes to the one that's open come first
  async function open(t: any) {
    if (task.value && task.value.id !== t.id) {
      const may = mayLeave()
      if (may !== true && !(await may)) return
    }
    task.value = t
  }
  async function close({ refocus = true } = {}) {
    const id = task.value?.id
    task.value = null
    if (!id || !refocus) return
    await nextTick()
    focusTask(id, '.task-open')
  }

  return { task, open, close }
}
