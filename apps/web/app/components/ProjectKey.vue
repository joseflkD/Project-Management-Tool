<!-- A project's key (or a task's code) on its lane color. -->
<script setup>
defineProps({
  project: { type: Object, required: true }, // { key, color }
  text:    { type: String, default: '' },    // instead of the key, e.g. "TL-12"
})
</script>

<template>
  <span :class="['inline-flex shrink-0 items-center rounded-md bg-lane-soft px-2 py-0.5 text-xs font-semibold tabular-nums text-fg', laneClass(project.color)]">{{ text || project.key }}</span>
</template>
