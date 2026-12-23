<!--
  A ⋯ button with a short menu under it, for a page's less common actions.
  `items`: [{ label, run, danger?, checked?, divider? }]; `checked` marks the
  choice that's on, `divider` draws a line above. Arrow keys move, Escape or Tab closes.
-->
<script setup>
defineProps({
  label: { type: String, required: true }, // for screen readers
  items: { type: Array, required: true },
})
const open = ref(false)
const root = ref(null)
const button = ref(null)
const shift = ref(0) // sideways, to stay on narrow screens
const options = () => [...(root.value?.querySelectorAll('[role^="menuitem"]') ?? [])]

async function show() {
  shift.value = 0
  open.value = true
  await nextTick()
  const box = root.value.querySelector('[role="menu"]').getBoundingClientRect()
  shift.value = Math.max(0, 12 - box.left)
  options()[0]?.focus({ preventScroll: true })
}
function close(refocus = true) {
  open.value = false
  if (refocus) button.value?.focus()
}
function choose(item) {
  close()
  item.run()
}
function onKeydown(e) {
  if (!open.value) {
    if (e.key === 'ArrowDown') { e.preventDefault(); show() }
    return
  }
  const els = options()
  const i = els.indexOf(document.activeElement)
  const go = (n) => { e.preventDefault(); els[(n + els.length) % els.length]?.focus() }
  if (e.key === 'ArrowDown') go(i + 1)
  else if (e.key === 'ArrowUp') go(i - 1)
  else if (e.key === 'Home') go(0)
  else if (e.key === 'End') go(els.length - 1)
  else if (e.key === 'Escape') { e.preventDefault(); close() }
  else if (e.key === 'Tab') close(false)
}
const onPointerDown = (e) => { if (open.value && !root.value?.contains(e.target)) close(false) }
onMounted(() => document.addEventListener('pointerdown', onPointerDown))
onBeforeUnmount(() => document.removeEventListener('pointerdown', onPointerDown))
</script>

<template>
  <div ref="root" class="relative" @keydown="onKeydown">
    <button ref="button" type="button" class="btn-secondary w-11 !px-0" :aria-label="label" aria-haspopup="menu" :aria-expanded="open" @click="open ? close() : show()">
      <span class="material-symbols-outlined text-[22px]" aria-hidden="true">more_horiz</span>
    </button>
    <div v-if="open" role="menu" :aria-label="label" class="absolute right-0 top-full z-30 mt-1.5 w-56 rounded-xl border border-border bg-surface p-1.5 shadow-xl shadow-black/15" :style="{ transform: `translateX(${shift}px)` }">
      <template v-for="item in items" :key="item.label">
      <div v-if="item.divider" role="separator" class="my-1.5 border-t border-border"></div>
      <button
        type="button" tabindex="-1"
        :role="'checked' in item ? 'menuitemradio' : 'menuitem'" :aria-checked="'checked' in item ? item.checked : undefined"
        :class="['flex min-h-11 w-full items-center justify-between rounded-lg px-3 text-left text-sm focus:outline-none', item.danger ? 'text-danger hover:bg-danger/10 focus:bg-danger/10' : 'text-fg hover:bg-surface-2 focus:bg-surface-2']"
        @click="choose(item)"
      >{{ item.label }}<span v-if="item.checked" class="material-symbols-outlined text-[18px] text-accent-fg" aria-hidden="true">check</span></button>
      </template>
    </div>
  </div>
</template>
