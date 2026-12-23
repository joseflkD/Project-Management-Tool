/**
 * Something you chose on a project's page (its view, whose tasks), remembered
 * for each project in a cookie, so the server renders it too. '' forgets it.
 * Without `days` it lasts until the browser closes.
 */
const MAX = 50 // projects; the ones changed longest ago are forgotten first

export function useProjectChoice(key: string, projectId: () => string | number, days?: number) {
  // Pairs rather than an object, which would sort the ids and lose their order
  const saved = useCookie<[string, string][]>(`tasklane-project-${key}`, {
    default: () => [], sameSite: 'lax', maxAge: days && days * 86400,
  })
  return computed<string>({
    get: () => (Array.isArray(saved.value) ? saved.value : []).find(p => p?.[0] === String(projectId()))?.[1] ?? '',
    set: (value) => {
      const id = String(projectId())
      const rest = (Array.isArray(saved.value) ? saved.value : []).filter(p => p?.[0] !== id)
      saved.value = value ? [...rest, [id, value] as [string, string]].slice(-MAX) : rest
    },
  })
}
