<!--
  "Deleted TL-12 · Undo" at the bottom of the screen while a delete can
  still be undone (see useUndoableDelete), or an error if it failed.
  Announced to screen readers. It only takes keyboard focus when the
  delete left focus nowhere (the deleted card's menu button is gone).
-->
<script setup>
const props = defineProps({
  pending: { type: Object, default: null }, // { task: { code, title } }
  error: { type: String, default: '' },
})
const emit = defineEmits(['undo', 'dismiss'])

const undoButton = ref(null)
watch(() => props.pending, async (now) => {
  if (!now) return
  await nextTick()
  if (document.activeElement === document.body) undoButton.value?.focus()
})
</script>

<template>
  <Teleport to="body">
    <div class="pointer-events-none fixed inset-x-0 bottom-4 z-[70] flex justify-center px-4" role="status" aria-live="polite">
      <!-- Rises from the bottom edge and leaves the same way. Transitions, not
           keyframes, so a quick delete-undo-delete turns around mid-way. -->
      <Transition
        enter-from-class="translate-y-full opacity-0"
        enter-active-class="transition-[opacity,transform] duration-[400ms] ease-[ease]"
        leave-active-class="transition-[opacity,transform] duration-[400ms] ease-[ease]"
        leave-to-class="translate-y-full opacity-0"
      >
        <div
          v-if="pending || error"
          class="pointer-events-auto flex max-w-md items-center gap-3 rounded-xl border border-border bg-surface px-4 py-3 text-sm shadow-xl shadow-black/20"
        >
          <template v-if="pending">
            <span class="material-symbols-outlined text-[20px] text-muted" aria-hidden="true">delete</span>
            <p class="flex min-w-0 items-baseline gap-1.5 text-fg">
              <span class="shrink-0">Deleted</span>
              <span class="shrink-0 font-mono text-xs font-semibold text-accent-fg">{{ pending.task.code }}</span>
              <span class="truncate">{{ pending.task.title }}</span>
            </p>
            <button ref="undoButton" type="button" class="ml-auto shrink-0 rounded-md px-2 py-1 font-semibold text-accent-fg hover:bg-accent/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent" @click="emit('undo')">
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
