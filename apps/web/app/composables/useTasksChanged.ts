/**
 * A counter that goes up when a task is added from the top bar, for pages
 * whose lists don't reload with refreshNuxtData(): watch(version, reload).
 */
export function useTasksChanged() {
  const version = useState('tasks-changed', () => 0)
  return { version, bump: () => { version.value++ } }
}
