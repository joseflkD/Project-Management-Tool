// Where keyboard focus goes when the thing that had it disappears.

/** Focus a task's row in a list. False if it isn't on the page. */
export function focusTask(id: number, part = 'button') {
  const el = document.querySelector<HTMLElement>(`[data-task-id="${id}"] ${part}`)
  el?.focus()
  return !!el
}

/** Focus the page's content, without scrolling */
export function focusPage() {
  document.getElementById('main')?.focus({ preventScroll: true })
}

/** Nothing has focus, or only a notice that's on its way out */
export function focusIsNowhere() {
  const el = document.activeElement
  return !el || el === document.body || !!el.closest('[data-notice]')
}
