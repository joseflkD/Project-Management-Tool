/**
 * A button that opens a small panel (your account, notifications). It closes
 * on Escape, on a click or tab elsewhere, and when the page changes. Put
 * `root` on the element around both, with @focusout and @keydown.
 */
export function useDisclosure() {
  const open = ref(false)
  const root = ref<HTMLElement | null>(null)
  const button = ref<HTMLElement | null>(null)
  const route = useRoute()

  function onFocusOut(e: FocusEvent) {
    if (e.relatedTarget && !root.value?.contains(e.relatedTarget as Node)) open.value = false
  }
  function onKeydown(e: KeyboardEvent) {
    if (e.key !== 'Escape' || !open.value) return
    open.value = false
    button.value?.focus()
  }
  // Safari doesn't focus a clicked button, so focusout alone would miss clicks elsewhere
  function onPointerDown(e: PointerEvent) {
    if (open.value && !root.value?.contains(e.target as Node)) open.value = false
  }
  onMounted(() => document.addEventListener('pointerdown', onPointerDown))
  onBeforeUnmount(() => document.removeEventListener('pointerdown', onPointerDown))
  watch(() => route.fullPath, () => { open.value = false })

  return { open, root, button, onFocusOut, onKeydown }
}
