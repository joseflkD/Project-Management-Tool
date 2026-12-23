<!-- How far your projects under way have got, on Home. Counts everyone's tasks. -->
<script setup>
const props = defineProps({ projects: { type: Array, required: true } })
const MAX_SHOWN = 5
const share = p => (p.tasks_total ? p.tasks_done / p.tasks_total : 0)
const shown = computed(() => props.projects.slice(0, MAX_SHOWN))
</script>

<template>
  <section class="card" aria-labelledby="progress-heading">
    <h2 id="progress-heading" class="section-title">Projects</h2>
    <ul class="mt-2">
      <li v-for="p in shown" :key="p.id" :class="laneClass(p.color)">
        <NuxtLink :to="`/projects/${p.id}`" class="-mx-2 block rounded-lg px-2 py-2.5 text-sm hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg">
          <span class="flex items-baseline justify-between gap-3">
            <span class="min-w-0 truncate font-medium text-fg" :title="p.name">{{ p.name }}</span>
            <span class="shrink-0 tabular-nums text-muted">{{ p.tasks_total ? `${p.tasks_done} of ${p.tasks_total} done` : 'No tasks yet' }}</span>
          </span>
          <span class="mt-2 block h-2 overflow-hidden rounded-full bg-track" aria-hidden="true">
            <span class="block h-full rounded-full bg-lane-strong transition-transform duration-300 ease-out-strong" :style="{ transform: `translateX(${(share(p) - 1) * 100}%)` }"></span>
          </span>
        </NuxtLink>
      </li>
    </ul>
    <NuxtLink v-if="projects.length > MAX_SHOWN" to="/projects" class="link-button -ml-2 mt-1 inline-flex items-center">All {{ projects.length }} projects</NuxtLink>
  </section>
</template>
