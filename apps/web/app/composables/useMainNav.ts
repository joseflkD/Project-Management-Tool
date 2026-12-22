/** The five main pages, for the top bar and the phone's bottom bar. */
export function useMainNav() {
  const route = useRoute()
  const { counts } = useMyTaskCounts()

  return computed(() => [
    { icon: 'home',       label: 'Home',     to: '/dashboard' },
    { icon: 'view_day',   label: 'Projects', to: '/projects' },
    { icon: 'task_alt',   label: 'My tasks', to: '/my-tasks', badge: counts.value?.open || null },
    { icon: 'group',      label: 'Team',     to: '/team' },
    { icon: 'bar_chart',  label: 'Reports',  to: '/reports' },
  ].map(item => ({ ...item, active: route.path === item.to || route.path.startsWith(`${item.to}/`) })))
}
