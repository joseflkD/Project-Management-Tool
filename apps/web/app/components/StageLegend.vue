<!-- What the three pieces of a StageBar mean, under a list that uses them.
     Hidden from screen readers, which hear each task's stage by name. -->
<script setup>
const STAGES = TASK_COLUMNS.filter(c => c.value !== 'done')
</script>

<template>
  <div :class="['flex flex-wrap items-center gap-x-6 gap-y-1.5 px-1 text-sm text-muted', laneClass()]" aria-hidden="true">
    <span v-for="s in STAGES" :key="s.value" class="flex items-center gap-2"><StageBar :status="s.value" silent />{{ s.label }}</span>
  </div>
</template>
