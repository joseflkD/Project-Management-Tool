<!--
  Notices at the bottom of the screen, one above the other: "Finished … ·
  Undo" (useTaskChanges), "Deleted … · Undo" (useUndoableDelete), "Added to … ·
  Show" for a new task the list doesn't show (useAddedTask), or an error, which
  stays until it's dismissed or something else is changed.
  Announced to screen readers. An Undo only takes keyboard focus when the
  change left focus nowhere (the task's own button is gone).
-->
<script setup>
const props = defineProps({
  finished: { type: Array, default: () => [] }, // [{ task }]
  pending: { type: Object, default: null }, // { task }, being deleted
  added: { type: Object, default: null }, // { project: { name } }
  error: { type: String, default: '' },
})
const emit = defineEmits(['undo-finish', 'undo-delete', 'show-added', 'dismiss'])

const root = ref(null)
const notices = computed(() => [
  props.finished.length && {
    key: 'finished', lead: 'Finished', what: props.finished.length === 1 ? props.finished[0].task.title : `${props.finished.length} tasks`, action: 'Undo', event: 'undo-finish',
  },
  props.pending && { key: 'deleted', lead: 'Deleted', what: props.pending.task.title, action: 'Undo', event: 'undo-delete' },
  props.added && { key: 'added', lead: 'Added to', what: props.added.project.name, action: 'Show', event: 'show-added' },
].filter(Boolean))

async function takeFocus(key) {
  await nextTick()
  if (document.activeElement === document.body) root.value?.querySelector(`[data-notice="${key}"] button`)?.focus()
}
async function dismiss() {
  emit('dismiss')
  await nextTick()
  if (focusIsNowhere()) focusPage()
}
watch(() => props.finished, now => { if (now.length) takeFocus('finished') })
watch(() => props.pending, now => { if (now) takeFocus('deleted') })
</script>

<template>
  <Teleport to="body">
    <div ref="root" class="pointer-events-none fixed inset-x-0 bottom-4 z-[70] max-lg:bottom-[76px] px-4" role="status" aria-live="polite">
      <!-- Rises from the bottom edge and leaves the same way. Transitions, not
           keyframes, so a quick delete-undo-delete turns around mid-way. -->
      <TransitionGroup
        tag="div" class="flex flex-col items-center gap-2"
        enter-from-class="translate-y-full opacity-0"
        enter-active-class="transition-[opacity,transform] duration-[400ms] ease-[ease]"
        leave-active-class="transition-[opacity,transform] duration-[400ms] ease-[ease]"
        leave-to-class="translate-y-full opacity-0"
      >
        <div
          v-for="n in notices" :key="n.key" :data-notice="n.key"
          class="pointer-events-auto flex max-w-[min(28rem,100%)] items-center gap-3 rounded-xl bg-soft px-4 py-2.5 text-sm shadow-lg shadow-black/15"
        >
          <p class="flex min-w-0 items-baseline gap-1.5 text-fg">
            <span class="shrink-0">{{ n.lead }}</span>
            <span class="truncate font-semibold">{{ n.what }}</span>
          </p>
          <button type="button" class="ml-auto min-h-9 shrink-0 rounded-md px-2 py-1 font-semibold text-accent-fg hover:bg-accent/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent" @click="emit(n.event)">
            {{ n.action }}
          </button>
        </div>
        <div
          v-if="error" key="error" data-notice="error"
          class="pointer-events-auto flex max-w-[min(28rem,100%)] items-center gap-3 rounded-xl border border-border bg-surface px-4 py-2.5 text-sm shadow-lg shadow-black/15"
        >
          <span class="material-symbols-outlined text-[20px] text-danger" aria-hidden="true">error</span>
          <p class="line-clamp-3 min-w-0 text-fg [overflow-wrap:anywhere]">{{ error }}</p>
          <button type="button" class="-mr-2 ml-auto flex size-10 shrink-0 items-center justify-center rounded-md text-muted hover:bg-surface-2 hover:text-fg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent" aria-label="Dismiss" @click="dismiss">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
          </button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>
