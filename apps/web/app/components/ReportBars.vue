<!--
  Ranked or ordered horizontal bars in one colour, each with its name and
  value written beside it. Rows: [{ key, label, count }].
-->
<script setup>
const props = defineProps({
  rows: { type: Array, required: true },
  unit: { type: String, default: 'task' },
})
const max = computed(() => Math.max(1, ...props.rows.map(r => r.count)))
const total = computed(() => props.rows.reduce((n, r) => n + r.count, 0))
const pct = r => (total.value ? Math.round((r.count / total.value) * 100) : 0)
</script>

<template>
  <ul class="space-y-3">
    <li
      v-for="r in rows"
      :key="r.key"
      class="grid grid-cols-[6.5rem_1fr_4.5rem] items-center gap-3 text-sm"
      :title="`${r.label}: ${r.count} ${r.count === 1 ? unit : `${unit}s`} (${pct(r)}%)`"
    >
      <span class="truncate text-muted">{{ r.label }}</span>
      <span class="h-2.5 rounded-sm bg-surface-2">
        <span
          v-if="r.count"
          class="block h-full rounded-r"
          :style="{ width: `${(r.count / max) * 100}%`, minWidth: '4px', background: 'rgb(var(--chart-1))' }"
        ></span>
      </span>
      <span class="text-right" style="font-variant-numeric: tabular-nums">
        <span class="font-semibold text-fg">{{ r.count }}</span>
        <span class="ml-1 text-xs text-muted">{{ pct(r) }}%</span>
      </span>
    </li>
  </ul>
</template>
