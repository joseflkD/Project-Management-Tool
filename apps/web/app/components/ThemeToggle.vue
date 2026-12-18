<!-- Cycles the theme preference: system → light → dark. -->
<script setup lang="ts">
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
      class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-muted transition-colors hover:bg-surface-2 hover:text-fg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent"
      :title="`${labels[current]} (click to change)`"
      :aria-label="`${labels[current]}, click to change`"
      @click="cycle"
    >
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ icons[current] }}</span>
    </button>
    <template #fallback>
      <span class="inline-block h-9 w-9" />
    </template>
  </ClientOnly>
</template>
