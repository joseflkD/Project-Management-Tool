<!-- The label colors as a row of round swatches (a radio group). v-model is the color name. -->
<script setup>
const model = defineModel({ type: String, default: 'blue' })
defineProps({ name: { type: String, required: true } }) // groups the radios
</script>

<template>
  <div role="radiogroup" aria-label="Color" class="flex flex-wrap gap-1.5">
    <label v-for="c in LABEL_COLORS" :key="c.value" class="relative cursor-pointer" :title="c.label">
      <input v-model="model" type="radio" :name="name" :value="c.value" class="peer sr-only" :aria-label="c.label" />
      <span
        :class="[
          'block size-7 rounded-full ring-offset-2 ring-offset-surface transition-shadow peer-focus-visible:ring-2 peer-focus-visible:ring-accent',
          c.dot,
          model === c.value ? 'ring-2 ring-fg' : '',
        ]"
      ></span>
      <span v-if="model === c.value" class="material-symbols-outlined pointer-events-none absolute inset-0 flex items-center justify-center text-[16px] text-white" aria-hidden="true">check</span>
    </label>
  </div>
</template>
