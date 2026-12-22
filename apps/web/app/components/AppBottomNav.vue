<!-- Below lg: the five main pages along the bottom of the screen. -->
<script setup>
const nav = useMainNav()
</script>

<template>
  <nav aria-label="Main" class="grid shrink-0 grid-cols-5 border-t border-border bg-bg px-1 pb-[env(safe-area-inset-bottom)] lg:hidden">
    <NuxtLink
      v-for="item in nav" :key="item.to" :to="item.to"
      :aria-current="item.active ? 'page' : undefined"
      :class="[
        'flex min-h-[60px] flex-col items-center justify-center gap-0.5 rounded-lg text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-fg',
        item.active ? 'font-semibold text-accent-fg' : 'font-medium text-muted',
      ]"
    >
      <span class="material-symbols-outlined text-[24px]" :style="item.active ? { fontVariationSettings: `'FILL' 1` } : undefined" aria-hidden="true">{{ item.icon }}</span>
      {{ item.label }}
      <span v-if="item.badge" class="sr-only">, {{ item.badge }} open</span>
    </NuxtLink>
  </nav>
</template>
