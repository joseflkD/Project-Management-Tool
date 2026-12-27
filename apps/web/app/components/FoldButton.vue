<!--
  A card's heading as the button that folds the card away. Goes inside the
  heading; `controls` is the id of what it hides.
-->
<script setup>
defineProps({
  open: { type: Boolean, required: true },
  controls: { type: String, required: true },
})
defineEmits(['toggle'])
</script>

<template>
  <button
    type="button" :aria-expanded="open" :aria-controls="controls"
    class="-mx-3 -my-2 flex min-h-11 w-[calc(100%+1.5rem)] items-center justify-between gap-3 rounded-xl px-3 text-left transition-colors hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent"
    @click="$emit('toggle')"
  >
    <span class="flex min-w-0 flex-wrap items-center gap-x-2.5"><slot /></span>
    <span :class="['material-symbols-outlined shrink-0 text-[22px] text-muted transition-transform duration-200 motion-reduce:transition-none', open && 'rotate-180']" aria-hidden="true">expand_more</span>
  </button>
</template>
