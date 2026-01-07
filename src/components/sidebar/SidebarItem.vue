<template>
  <a :href="href" class="flex items-center gap-3 transition-all duration-200 rounded-lg overflow-hidden relative"
    :class="[
      active
        ? 'bg-primary/10 text-primary dark:bg-[#292e38] dark:text-white'
        : 'hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-[#9da6b8]',
      isOpen ? 'px-3 py-2.5 justify-start' : 'px-2.5 py-3 justify-center'
    ]">
    <!-- Icon -->
    <span class="material-symbols-outlined text-xl shrink-0">{{ icon }}</span>

    <!-- Label (visible only when sidebar is open) -->
    <p v-if="isOpen" class="text-sm font-medium truncate flex-1 transition-all duration-200">
      {{ label }}
    </p>

    <!-- Badge -->
    <span v-if="badge && isOpen"
      class="ml-auto bg-primary text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full transition-all duration-200">
      {{ badge }}
    </span>
  </a>
</template>

<script setup>
defineProps({
  icon: String,
  label: String,
  active: { type: Boolean, default: false },
  badge: { type: Number, default: null },
  href: { type: String, default: '#' },
  isOpen: { type: Boolean, default: true } // pass sidebar state
})
</script>
