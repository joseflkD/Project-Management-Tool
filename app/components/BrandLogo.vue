<!-- Tasklane mark + wordmark. Same artwork as public/tasklane.svg. -->
<script setup lang="ts">
const props = withDefaults(defineProps<{
  size?: number
  showName?: boolean
}>(), {
  size: 32,
  showName: true,
})
</script>

<template>
  <span class="inline-flex items-center gap-2.5">
    <svg
      :width="props.size"
      :height="props.size"
      viewBox="0 0 32 32"
      fill="none"
      aria-hidden="true"
      class="shrink-0 drop-shadow-[0_4px_12px_rgb(var(--accent)/0.35)]"
    >
      <defs>
        <linearGradient id="brand-logo-bg" x1="0" y1="0" x2="32" y2="32" gradientUnits="userSpaceOnUse">
          <stop offset="0" stop-color="rgb(var(--accent))" stop-opacity="0.85" />
          <stop offset="1" stop-color="rgb(var(--accent-hover))" />
        </linearGradient>
      </defs>
      <rect width="32" height="32" rx="8" fill="url(#brand-logo-bg)" />
      <rect x="7" y="8.5" width="18" height="3.5" rx="1.75" fill="white" />
      <rect x="7" y="14.25" width="12" height="3.5" rx="1.75" fill="white" fill-opacity="0.8" />
      <rect x="7" y="20" width="7" height="3.5" rx="1.75" fill="white" fill-opacity="0.6" />
    </svg>
    <span v-if="props.showName" class="text-lg font-bold tracking-tight text-fg">Tasklane</span>
  </span>
</template>
