<!-- Tasklane mark + wordmark: three lanes, each a little shorter. Same shapes as public/tasklane.svg. -->
<script setup lang="ts">
const props = withDefaults(defineProps<{
  size?: number
  showName?: boolean
  compact?: boolean // no name beside the mark on wide screens
  onSide?: boolean // on the slate menu
}>(), {
  size: 26,
  showName: true,
  onSide: false,
  compact: false,
})
</script>

<template>
  <span class="inline-flex items-center gap-2.5">
    <svg :width="props.size" :height="props.size" viewBox="0 0 26 26" aria-hidden="true" :class="['shrink-0', props.onSide ? 'text-sun' : 'text-brand']">
      <path d="M2.5 5h21M2.5 13h15M2.5 21h8" stroke="currentColor" stroke-width="5" stroke-linecap="round" />
    </svg>
    <span v-if="props.showName" :class="['text-xl font-bold tracking-[-0.01em]', props.onSide ? 'text-white' : 'text-fg', props.compact && 'lg:hidden']">Tasklane</span>
  </span>
</template>
