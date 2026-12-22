import type { Ref } from 'vue'

/**
 * True once a useFetch has finished for the first time, and still true while
 * it reloads, so what's on the page (and the cursor in it) stays put.
 */
export function useLoadedOnce(pending: Ref<boolean>) {
  const before = ref(false)
  watch(pending, (value) => { if (!value) before.value = true }, { immediate: true })
  // Reads `pending` too: watchers don't run while the server renders
  return computed(() => before.value || !pending.value)
}
