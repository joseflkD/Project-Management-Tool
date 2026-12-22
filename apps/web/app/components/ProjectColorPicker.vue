<!-- The project colors as a row of swatches (a radio group). v-model is the color name; '' means "pick for me". -->
<script setup>
const model = defineModel({ type: String, default: '' })
</script>

<template>
  <div role="radiogroup" aria-label="Color" class="flex flex-wrap gap-2">
    <label v-for="c in LANE_COLORS" :key="c.value" :class="['relative cursor-pointer', laneClass(c.value)]" :title="c.label">
      <input v-model="model" type="radio" name="project-color" :value="c.value" class="peer sr-only" :aria-label="c.label" />
      <span :class="['flex h-11 w-12 items-center justify-center rounded-xl bg-lane-strong text-bg ring-offset-2 ring-offset-surface peer-focus-visible:ring-2 peer-focus-visible:ring-fg', model === c.value && 'ring-2 ring-fg']">
        <span v-if="model === c.value" class="material-symbols-outlined text-[20px]" aria-hidden="true">check</span>
      </span>
    </label>
  </div>
</template>
