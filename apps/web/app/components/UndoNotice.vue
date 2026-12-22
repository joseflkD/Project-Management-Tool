<!--
  "Deleted TL-12 · Undo" or "Finished … · Undo" at the bottom of the screen
  while a delete (useUndoableDelete) or a finished task (useTaskChanges) can
  still be undone, or an error if a delete failed.
  Announced to screen readers. It only takes keyboard focus when the
  change left focus nowhere (the task's own button is gone).
-->
<script setup>
const props = defineProps({
  pending: { type: Object, default: null }, // { task: { code, title } }
  finished: { type: Object, default: null }, // { task }, shown before `pending`
  error: { type: String, default: '' },
})
const emit = defineEmits(['undo', 'dismiss'])

const undoButton = ref(null)
const shown = computed(() => props.finished ?? props.pending)
watch(shown, async (now) => {
  if (!now) return
  await nextTick()
  if (document.activeElement === document.body) undoButton.value?.focus()
})
</script>

<template>
  <Teleport to="body">
    <div class="pointer-events-none fixed inset-x-0 bottom-4 z-[70] max-lg:bottom-[76px] flex justify-center px-4" role="status" aria-live="polite">
      <!-- Rises from the bottom edge and leaves the same way. Transitions, not
           keyframes, so a quick delete-undo-delete turns around mid-way. -->
      <Transition
        enter-from-class="translate-y-full opacity-0"
        enter-active-class="transition-[opacity,transform] duration-[400ms] ease-[ease]"
        leave-active-class="transition-[opacity,transform] duration-[400ms] ease-[ease]"
        leave-to-class="translate-y-full opacity-0"
      >
        <div
          v-if="shown || error"
          class="pointer-events-auto flex max-w-md items-center gap-3 rounded-xl px-4 py-2.5 text-sm shadow-lg shadow-black/15"
          :class="shown ? 'bg-soft' : 'border border-border bg-surface'"
        >
          <template v-if="shown">
            <p class="flex min-w-0 items-baseline gap-1.5 text-fg">
              <span class="shrink-0">{{ finished ? 'Finished' : 'Deleted' }}</span>
              <span class="truncate font-semibold">{{ shown.task.title }}</span>
            </p>
            <button ref="undoButton" type="button" class="ml-auto shrink-0 min-h-9 rounded-md px-2 py-1 font-semibold text-accent-fg hover:bg-accent/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent" @click="emit('undo')">
              Undo
            </button>
          </template>
          <template v-else>
            <span class="material-symbols-outlined text-[20px] text-danger" aria-hidden="true">error</span>
            <p class="min-w-0 text-fg">{{ error }}</p>
            <button type="button" class="ml-auto shrink-0 rounded-md p-1 text-muted hover:bg-surface-2 hover:text-fg" aria-label="Dismiss" @click="emit('dismiss')">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
            </button>
          </template>
        </div>
      </Transition>
    </div>
  </Teleport>
</template>
