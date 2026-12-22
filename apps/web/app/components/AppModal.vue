<!--
  AppModal — a centred dialog over a dimmed page.
  Closes on Escape, the ✕ button or a click on the backdrop (unless `persistent`).
-->
<script setup>
const props = defineProps({
  open:       { type: Boolean, default: false },
  title:      { type: String, required: true },
  persistent: { type: Boolean, default: false }, // e.g. while saving
  wide:       { type: Boolean, default: false }, // for longer forms
})
const emit = defineEmits(['close'])

const panel = ref(null)

function close() {
  if (!props.persistent) emit('close')
}

function onKeydown(e) {
  if (e.key === 'Escape') close()
}

watch(() => props.open, async (open) => {
  if (!import.meta.client) return
  if (open) {
    document.addEventListener('keydown', onKeydown)
    await nextTick()
    panel.value?.querySelector('input, textarea, select, button:not([data-close])')?.focus()
  } else {
    document.removeEventListener('keydown', onKeydown)
  }
}, { immediate: true }) // also when the dialog starts open

onBeforeUnmount(() => {
  if (import.meta.client) document.removeEventListener('keydown', onKeydown)
})
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition-opacity duration-150"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-150"
      leave-to-class="opacity-0"
    >
      <div v-if="open" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4">
        <div class="absolute inset-0 bg-black/60" aria-hidden="true" @click="close"></div>
        <div
          ref="panel"
          role="dialog"
          aria-modal="true"
          :aria-label="title"
          :class="wide ? 'sm:max-w-2xl' : 'sm:max-w-lg'"
          class="relative w-full max-h-[92vh] overflow-y-auto custom-scrollbar rounded-t-2xl sm:rounded-2xl border border-border bg-surface shadow-2xl"
        >
          <div class="flex items-center justify-between gap-4 px-6 pt-5 pb-3">
            <h2 class="text-2xl font-semibold leading-tight tracking-[-0.01em] text-fg">{{ title }}</h2>
            <button
              type="button"
              data-close
              class="flex size-11 -mr-2 shrink-0 items-center justify-center rounded-full text-fg hover:bg-surface-2 hover:text-fg transition-colors"
              aria-label="Close"
              @click="close"
            >
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
          </div>
          <div class="px-6 pb-6">
            <slot />
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
