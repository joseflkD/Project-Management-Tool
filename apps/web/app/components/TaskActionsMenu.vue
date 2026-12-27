<!--
  The "⋯" menu on a task: open it, move it to tomorrow, change its stage
  or priority, assign it to yourself or unassign it, copy its link, delete it.
  The parent does the saving: `change` gets the fields to PATCH, e.g.
  { status: 'done' }, and `delete` asks for the task to be deleted.

  A WAI-ARIA menu button: Enter, Space or ↓ opens it on the first item,
  ↑ on the last; arrows, Home and End move; Escape or Tab closes it and
  focus goes back to the button. The menu is teleported to <body> so lists
  that clip their edges (overflow-hidden) don't cut it off, and opens
  upwards when there's no room below.
-->
<script setup>
const props = defineProps({
  task: { type: Object, required: true },
  disabled: { type: Boolean, default: false },
})
const emit = defineEmits(['open', 'change', 'delete'])

const { user } = useAuth()
const copied = ref(false)

const open = ref(false)
const button = ref(null)
const menu = ref(null)
const position = ref({ top: 0, left: 0, maxHeight: null, origin: 'top right' })
// Opened with the mouse or a tap: grow out of the button. Opened or used
// from the keyboard: appear and go instantly, as keyboard actions should.
const animated = ref(true)

const mine = computed(() => user.value && props.task.assignee?.id === user.value.id)

/** The menu's items, in order; dividers between groups. */
const items = computed(() => [
  { key: 'open', label: 'Open task', icon: 'open_in_new', run: () => emit('open') },
  ...!canEditTask(props.task) ? [] : changes.value,
  { key: 'copy', label: copied.value ? 'Link copied' : 'Copy link', icon: copied.value ? 'check' : 'link', keepOpen: true, run: copyLink },
  ...props.task.can?.delete
    ? [{ divider: true }, { key: 'delete', label: 'Delete', icon: 'delete', danger: true, run: () => emit('delete') }]
    : [],
])
const changes = computed(() => [
  ...props.task.status !== 'done' && props.task.due_on !== localDate(1)
    ? [{ key: 'tomorrow', label: 'Move to tomorrow', icon: 'event_upcoming', run: () => emit('change', { due_date: localDate(1) }) }]
    : [],
  { divider: true, heading: 'Stage' },
  ...TASK_COLUMNS.map(s => ({
    key: `status-${s.value}`,
    label: s.label,
    dot: TONE_CLASSES[s.tone].dot,
    checked: props.task.status === s.value,
    run: () => props.task.status !== s.value && emit('change', { status: s.value }),
  })),
  { divider: true, heading: 'Priority' },
  ...['low', 'medium', 'high', 'urgent'].map(p => ({
    key: `priority-${p}`,
    label: p[0].toUpperCase() + p.slice(1),
    dot: TONE_CLASSES[PRIORITY_TONES[p]].dot,
    checked: props.task.priority === p,
    run: () => props.task.priority !== p && emit('change', { priority: p }),
  })),
  { divider: true },
  mine.value
    ? { key: 'unassign', label: 'Unassign me', icon: 'person_remove', run: () => emit('change', { assignee_id: null }) }
    : { key: 'assign', label: 'Assign to me', icon: 'person_add', run: () => emit('change', { assignee_id: user.value.id }) },
])
const actionable = computed(() => items.value.filter(i => !i.divider))

// Where the menu goes: under the button, right edges lined up; above it if
// only that side has room; otherwise the roomier side, shortened to scroll
const MENU_WIDTH = 224
function place() {
  const r = button.value.getBoundingClientRect()
  const height = menu.value?.scrollHeight ?? 420
  const below = window.innerHeight - r.bottom - 12
  const above = r.top - 12
  // Below if it fits, else above if it fits, else the roomier side, scrolling
  const down = height <= below || (height > above && below >= above)
  const room = down ? below : above
  const shown = Math.min(height, room)
  const top = down ? r.bottom + 4 : r.top - shown - 4
  const left = Math.min(Math.max(8, r.right - MENU_WIDTH), window.innerWidth - MENU_WIDTH - 8)
  position.value = { top: Math.max(8, top), left, maxHeight: height > room ? room : null, origin: down ? 'top right' : 'bottom right' }
}

async function show(focus = 'first', { pointer = false } = {}) {
  if (props.disabled) return
  animated.value = pointer
  copied.value = false
  open.value = true
  place()
  await nextTick()
  place() // again, now the menu's real height is known
  const els = menuItems()
  ;(focus === 'last' ? els.at(-1) : els[0])?.focus({ preventScroll: true })
}

function close({ refocus = true } = {}) {
  if (!open.value) return
  open.value = false
  if (refocus) button.value?.focus({ preventScroll: true })
}

function menuItems() {
  return [...(menu.value?.querySelectorAll('[role^="menuitem"]') ?? [])]
}

function choose(item) {
  item.run()
  if (!item.keepOpen) close()
}

function onMenuKeydown(e) {
  animated.value = false
  const els = menuItems()
  const i = els.indexOf(document.activeElement)
  const go = n => { e.preventDefault(); els[(n + els.length) % els.length]?.focus({ preventScroll: true }) }
  switch (e.key) {
    case 'ArrowDown': return go(i + 1)
    case 'ArrowUp': return go(i - 1)
    case 'Home': return go(0)
    case 'End': return go(els.length - 1)
    case 'Escape': e.preventDefault(); return close()
    case 'Tab': return close({ refocus: false })
  }
}

function onButtonKeydown(e) {
  if (e.key === 'ArrowDown') { e.preventDefault(); show('first') }
  if (e.key === 'ArrowUp') { e.preventDefault(); show('last') }
}

async function copyLink() {
  const url = `${location.origin}/projects/${props.task.project?.id ?? props.task.project_id}?task=${props.task.id}`
  try {
    await navigator.clipboard.writeText(url)
    copied.value = true
    setTimeout(() => close(), 700)
  } catch {
    // Clipboard blocked (e.g. not https): fall back to showing the link
    window.prompt('Copy this link:', url)
    close()
  }
}

// Clicking elsewhere or resizing closes it; scrolling moves it with its
// button, until the button scrolls out of view
function onPointerDown(e) {
  if (!menu.value?.contains(e.target) && !button.value?.contains(e.target)) close({ refocus: false })
}
function onViewportChange(e) {
  if (e.type === 'resize') return close({ refocus: false })
  if (menu.value?.contains(e.target)) return
  const r = button.value?.getBoundingClientRect()
  if (!r || r.bottom < 0 || r.top > window.innerHeight) return close({ refocus: false })
  place()
}
watch(open, (isOpen) => {
  const method = isOpen ? 'addEventListener' : 'removeEventListener'
  document[method]('pointerdown', onPointerDown, true)
  window[method]('scroll', onViewportChange, true)
  window[method]('resize', onViewportChange)
})
onBeforeUnmount(() => { if (open.value) open.value = false })
</script>

<template>
  <button
    ref="button"
    type="button"
    :disabled="disabled"
    :aria-label="`Actions for ${task.code}`"
    aria-haspopup="menu"
    :aria-expanded="open"
    :class="[
      'flex size-10 shrink-0 items-center justify-center rounded-full text-fg transition-colors hover:bg-fg/10',
      'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg disabled:opacity-50',
      open && 'bg-fg/10',
    ]"
    @click.stop="open ? close() : show('first', { pointer: $event.detail > 0 })"
    @keydown="onButtonKeydown"
    @dragstart.stop.prevent
  >
    <span class="material-symbols-outlined text-[20px]" aria-hidden="true">more_horiz</span>
  </button>

  <Teleport to="body">
    <Transition
      :css="animated"
      enter-from-class="scale-95 opacity-0"
      enter-active-class="transition-[opacity,transform] duration-150 ease-out-strong"
      leave-active-class="transition-opacity duration-100 ease-out-strong"
      leave-to-class="opacity-0"
    >
    <div
      v-if="open"
      ref="menu"
      role="menu"
      :aria-label="`${task.code} actions`"
      class="fixed z-[60] w-56 overflow-y-auto overscroll-contain rounded-xl border border-border bg-surface p-1 shadow-xl shadow-black/20"
      :style="{ top: `${position.top}px`, left: `${position.left}px`, maxHeight: position.maxHeight ? `${position.maxHeight}px` : undefined, transformOrigin: position.origin }"
      @keydown="onMenuKeydown"
      @click.stop
    >
      <template v-for="(item, i) in items" :key="item.key ?? `divider-${i}`">
        <div v-if="item.divider" role="separator" class="my-1 border-t border-border">
          <p v-if="item.heading" class="px-2.5 pb-0.5 pt-2 text-xs font-semibold text-muted" aria-hidden="true">{{ item.heading }}</p>
        </div>
        <button
          v-else
          type="button"
          :role="'checked' in item ? 'menuitemradio' : 'menuitem'"
          :aria-checked="'checked' in item ? item.checked : undefined"
          tabindex="-1"
          :class="[
            'flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm transition-colors focus:outline-none',
            item.danger ? 'text-danger hover:bg-danger/10 focus:bg-danger/10' : 'text-fg hover:bg-surface-2 focus:bg-surface-2',
          ]"
          @click="choose(item)"
        >
          <span v-if="item.dot" :class="['ml-1 mr-0.5 size-2 shrink-0 rounded-full', item.dot]" aria-hidden="true"></span>
          <span v-else class="material-symbols-outlined text-[18px] text-muted" :class="item.danger && '!text-danger'" aria-hidden="true">{{ item.icon }}</span>
          <span class="flex-1">{{ item.label }}</span>
          <span v-if="item.checked" class="material-symbols-outlined text-[18px] text-accent-fg" aria-hidden="true">check</span>
        </button>
      </template>
    </div>
    </Transition>
  </Teleport>
</template>
