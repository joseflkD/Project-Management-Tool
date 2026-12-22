<!-- Three lanes along the bottom of the log in pages, in the logo's proportions. Decoration only. -->
<template>
  <div class="pointer-events-none absolute inset-x-0 bottom-0 flex flex-col gap-[3px]" aria-hidden="true">
    <div v-for="l in [['lane-amber', '100%'], ['lane-blue', '64%'], ['lane-coral', '36%']]" :key="l[0]" :class="['h-6 bg-lane-soft', l[0]]">
      <div class="h-full bg-lane" :style="{ width: l[1] }"></div>
    </div>
  </div>
</template>
