<!-- The logo's three lines along the foot of the log in pages. Decoration only. -->
<template>
  <div class="pointer-events-none absolute inset-x-0 bottom-0 flex flex-col gap-2 pb-6" aria-hidden="true">
    <div v-for="w in ['100%', '64%', '36%']" :key="w" class="h-3 rounded-r-full bg-side" :style="{ width: w }"></div>
  </div>
</template>
