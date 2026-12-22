<!--
  How far a task has got, as three pieces in its project's colour: one filled
  for To do, two for In progress, three for Review or Done. Needs a lane-*
  class on it or a parent.
-->
<script setup>
const props = defineProps({
  status: { type: String, required: true },
  silent: { type: Boolean, default: false }, // the stage is already written next to it
})
const stage = computed(() => TASK_COLUMNS.findIndex(c => c.value === props.status))
</script>

<template>
  <span class="flex shrink-0 gap-0.5" :title="TASK_COLUMNS[stage]?.label">
    <span v-for="n in 3" :key="n" :class="['h-[7px] w-[11px] rounded-full', stage >= n - 1 ? 'bg-lane-strong' : 'bg-track']" aria-hidden="true"></span>
    <span v-if="!silent" class="sr-only">{{ TASK_COLUMNS[stage]?.label }}, </span>
  </span>
</template>
