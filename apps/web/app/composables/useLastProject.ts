/** The project you last added a task to, in this browser: new tasks start there. */
const KEY = 'tasklane-last-project'

export function useLastProject() {
  /** Its id if it's one of `projects`, else the first one's. Browser only. */
  function pick(projects: { id: number }[]) {
    let last = 0
    try { last = Number(localStorage.getItem(KEY)) } catch { /* storage is blocked */ }
    return (projects.find(p => p.id === last) ?? projects[0])?.id
  }
  function remember(id: number) {
    try { localStorage.setItem(KEY, String(id)) } catch { /* storage is blocked */ }
  }
  return { pick, remember }
}
