/**
 * A new task that the list on the page doesn't show, because of a filter or
 * because it's further down: UndoNotice says where it went for a few seconds.
 * Once it's on the page, point() focuses its row and highlights it for a moment.
 */
export function useAddedTask(seconds = 10) {
  const added = ref<any>(null)
  const highlighted = ref<number | null>(null)
  let timer: ReturnType<typeof setTimeout>
  let highlightTimer: ReturnType<typeof setTimeout>

  function clear() {
    clearTimeout(timer)
    added.value = null
  }
  function note(task: any) {
    clear()
    added.value = task
    timer = setTimeout(clear, seconds * 1000)
  }
  async function point(id: number) {
    await nextTick()
    focusTask(id, '.task-open')
    highlighted.value = id
    clearTimeout(highlightTimer)
    highlightTimer = setTimeout(() => { highlighted.value = null }, 3000)
  }
  onBeforeUnmount(() => {
    clear()
    clearTimeout(highlightTimer)
  })

  return { added, highlighted, note, clear, point }
}
