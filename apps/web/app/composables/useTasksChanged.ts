/**
 * A counter that goes up when a task is added from the top bar, for pages
 * whose lists don't reload with refreshNuxtData(): watch(version, reload).
 * `lastAdded` is that task, set once those lists have reloaded.
 */
export function useTasksChanged() {
  const version = useState('tasks-changed', () => 0)
  const lastAdded = useState<any>('last-added-task', () => null)
  return { version, lastAdded, bump: () => { version.value++ } }
}
