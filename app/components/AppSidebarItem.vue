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
      'flex items-center gap-3 px-3 py-2.5 rounded-lg transition-colors cursor-pointer group',
      active
        ? 'bg-primary/10 text-primary'
        : 'text-text-secondary hover:bg-[#1c1f26] hover:text-white',
      !isOpen ? 'justify-center' : '',
    ]"
  >
    <span class="material-symbols-outlined text-[22px] shrink-0">{{ icon }}</span>
    <span v-if="label" class="text-sm font-medium truncate flex-1">{{ label }}</span>
    <span
      v-if="badge && isOpen"
      class="ml-auto bg-primary text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none"
    >{{ badge }}</span>
  </NuxtLink>
</template>
