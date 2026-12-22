<!-- A task's labels, kept quiet so they don't compete with project colors: a dot and the name, the first few, then "+N". -->
<script setup>
const props = defineProps({
  labels: { type: Array, default: () => [] },
  max:    { type: Number, default: 3 },
})
const rest = computed(() => props.labels.slice(props.max))
</script>

<template>
  <ul v-if="labels.length" class="flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-fg" aria-label="Labels">
    <li v-for="l in labels.slice(0, max)" :key="l.id" class="flex items-center gap-1.5">
      <span :class="['size-2 shrink-0 rounded-full ring-1 ring-bg', labelColor(l.color).dot]" aria-hidden="true"></span>{{ l.name }}
    </li>
    <li v-if="rest.length" :title="rest.map(l => l.name).join(', ')">+{{ rest.length }}<span class="sr-only"> more: {{ rest.map(l => l.name).join(', ') }}</span></li>
  </ul>
</template>
