import type { Ref } from 'vue'

/**
 * Fades the top or bottom of a scrolling list while there's more that way,
 * instead of cutting items off. `inset` is padding at each end that should
 * stay empty while something is hidden there. Bind `fade` as its style.
 */
export function useScrollFade(el: Ref<HTMLElement | null>, inset = 0) {
  const above = ref(false)
  const below = ref(false)
  function update() {
    const e = el.value
    if (!e) return
    above.value = e.scrollTop > 1
    below.value = e.scrollHeight - e.clientHeight - e.scrollTop > 1
  }
  const fade = computed(() => {
    if (!above.value && !below.value) return undefined
    const top = above.value ? `transparent ${inset}px, #000 ${inset + 20}px` : '#000 0'
    const bottom = below.value ? `#000 calc(100% - ${inset + 20}px), transparent calc(100% - ${inset}px)` : '#000 100%'
    const mask = `linear-gradient(${top}, ${bottom})`
    return { maskImage: mask, WebkitMaskImage: mask }
  })

  let observer: ResizeObserver | undefined
  onMounted(() => {
    observer = new ResizeObserver(update) // when the window or the menu changes size
    if (el.value) observer.observe(el.value)
    el.value?.addEventListener('scroll', update, { passive: true })
    update()
  })
  onUpdated(update) // more or fewer items
  onBeforeUnmount(() => {
    observer?.disconnect()
    el.value?.removeEventListener('scroll', update)
  })
  return fade
}
