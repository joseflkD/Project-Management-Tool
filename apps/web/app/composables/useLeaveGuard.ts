/**
 * Something open on the page with unsaved changes (TaskPanel) can ask before
 * it's closed or replaced. `ask` answers whether to go ahead: true, or a
 * promise once someone has to choose. Only one at a time, in the browser.
 */
type Ask = () => true | Promise<boolean>
let current: Ask | null = null

/** May what's open be closed or replaced? */
export const mayLeave = (): true | Promise<boolean> => current?.() ?? true

/** Ask before opening something else, going to another page or closing the tab */
export function useLeaveGuard(ask: Ask, unsaved: () => boolean) {
  const onUnload = (e: BeforeUnloadEvent) => { if (unsaved()) e.preventDefault() }
  let stop: (() => void) | undefined
  onMounted(() => {
    current = ask
    window.addEventListener('beforeunload', onUnload)
    // Logged out: nothing can be saved any more
    stop = useRouter().beforeEach((to, from) => to.path === from.path || to.path === '/login' ? true : ask())
  })
  onBeforeUnmount(() => {
    if (current === ask) current = null
    window.removeEventListener('beforeunload', onUnload)
    stop?.()
  })
}
