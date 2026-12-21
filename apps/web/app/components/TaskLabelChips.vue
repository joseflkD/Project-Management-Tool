<!-- A task's labels as colored chips: the first few, then "+N" for the rest. -->
<script setup>
const props = defineProps({
  labels: { type: Array, default: () => [] },
  max:    { type: Number, default: 3 },
})
const rest = computed(() => props.labels.slice(props.max))
</script>

<template>
  <ul v-if="labels.length" class="flex flex-wrap gap-1" aria-label="Labels">
    <li v-for="l in labels.slice(0, max)" :key="l.id" :class="['rounded-full px-2 py-0.5 text-[11px] font-semibold', labelColor(l.color).chip]">{{ l.name }}</li>
    <li v-if="rest.length" class="rounded-full bg-surface-2 px-2 py-0.5 text-[11px] text-muted" :title="rest.map(l => l.name).join(', ')">+{{ rest.length }}<span class="sr-only"> more: {{ rest.map(l => l.name).join(', ') }}</span></li>
  </ul>
</template>
