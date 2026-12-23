/** Your projects with their progress: one request shared by the side menu and Home. */
export function useNavProjects() {
  return useFetch<any[]>('/projects', {
    key: 'nav-projects',
    baseURL: useRuntimeConfig().public.apiBase,
    headers: useApiHeaders(),
    default: () => [],
  })
}
