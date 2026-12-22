/**
 * useMyTaskCounts – how many of the user's tasks are open, overdue and done.
 * Shared state, so the top bar's badge updates when My Tasks changes a task.
 */
export function useMyTaskCounts() {
  const counts = useState<{ open: number, overdue: number, done: number } | null>('my-task-counts', () => null)
  const { request } = useApi()

  async function refresh() {
    try {
      counts.value = await request('/tasks/my/counts')
    } catch {
      // Not critical: keep the last known numbers
    }
  }

  return { counts, refresh }
}
