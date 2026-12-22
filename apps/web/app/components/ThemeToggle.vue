<!-- Cycles the theme preference: system → light → dark. -->
<script setup lang="ts">
defineProps<{ labelled?: boolean }>() // a full row with text, for the account menu
const colorMode = useColorMode()

const order = ['system', 'light', 'dark'] as const
const icons = { system: 'contrast', light: 'light_mode', dark: 'dark_mode' }
const labels = { system: 'System theme', light: 'Light theme', dark: 'Dark theme' }

const current = computed(() => (colorMode.preference as typeof order[number]) || 'system')

function cycle() {
  const next = order[(order.indexOf(current.value) + 1) % order.length]
  colorMode.preference = next
}
</script>

<template>
  <!-- ClientOnly: the stored preference is only known in the browser -->
  <ClientOnly>
    <button
      type="button"
      :class="[
        'transition-colors hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg',
        labelled ? 'flex min-h-11 w-full items-center justify-between rounded-xl px-3 text-sm font-medium text-fg' : 'inline-flex size-11 items-center justify-center rounded-full text-muted hover:text-fg',
      ]"
      :title="`${labels[current]} (click to change)`"
      :aria-label="`${labels[current]}, click to change`"
      @click="cycle"
    >
      <span v-if="labelled">{{ labels[current] }}</span>
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ icons[current] }}</span>
    </button>
    <template #fallback>
      <span class="inline-block size-11" />
    </template>
  </ClientOnly>
</template>
