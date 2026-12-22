<!-- One project in the list of them: its name, how far it has got and what's left. -->
<script setup>
const props = defineProps({ project: { type: Object, required: true } })
const status = computed(() => projectStatus(props.project.status))
const overdue = computed(() => isOverdue(props.project))
const people = computed(() => {
  const n = props.project.members?.length ?? 0
  return n === 1 ? 'Just one person' : `${n} people`
})
</script>

<template>
  <li :class="laneClass(project.color)">
    <NuxtLink :to="`/projects/${project.id}`" class="group block rounded-[18px] bg-lane-soft px-5 py-4 text-fg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg sm:px-6 sm:py-5">
      <h2 class="text-xl font-[650] leading-tight underline-offset-4 [overflow-wrap:anywhere] group-hover:underline">{{ project.name }}</h2>
      <p v-if="project.description" class="mt-1 line-clamp-1 max-w-2xl text-sm">{{ project.description }}</p>
      <div class="mt-3.5 h-2 overflow-hidden rounded-full bg-bg" aria-hidden="true">
        <div class="h-full rounded-full bg-lane-strong" :style="{ transform: `translateX(${project.progress - 100}%)` }"></div>
      </div>
      <p class="mt-2.5 flex flex-wrap gap-x-5 gap-y-1 text-sm">
        <span class="font-semibold">{{ project.tasks_total ? `${project.tasks_done} of ${project.tasks_total} done` : 'No tasks yet' }}</span>
        <span v-if="project.status !== 'active'">{{ status.label }}</span>
        <span>{{ people }}</span>
        <span v-if="project.due_date" :class="overdue && 'font-semibold'">{{ overdue ? 'Late, was due' : 'Finish by' }} {{ formatDate(project.due_date) }}</span>
      </p>
    </NuxtLink>
  </li>
</template>
