<script setup>
defineProps({
  icon:   { type: String, required: true },
  label:  { type: String, default: '' },
  active: { type: Boolean, default: false },
  badge:  { type: Number, default: null },
  to:     { type: String, default: '#' },
  isOpen: { type: Boolean, default: true },
})
</script>

<template>
  <NuxtLink
    :to="to"
    :class="[
      'relative flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors cursor-pointer group',
      active
        ? 'bg-accent/10 text-accent-fg font-semibold'
        : 'text-muted hover:bg-surface-2 hover:text-fg',
      !isOpen ? 'justify-center' : '',
    ]"
  >
    <span v-if="active" class="absolute left-0 top-2 bottom-2 w-0.5 rounded-full bg-accent"></span>
    <span class="material-symbols-outlined text-[22px] shrink-0">{{ icon }}</span>
    <span v-if="label" class="text-sm truncate flex-1">{{ label }}</span>
    <span
      v-if="badge && isOpen"
      class="ml-auto bg-accent text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none"
    >{{ badge }}</span>
  </NuxtLink>
</template>
