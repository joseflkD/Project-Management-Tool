<!-- One project as a full-width lane, filled as far as its tasks are done. -->
<script setup>
const props = defineProps({
  project: { type: Object, required: true },
  tall:    { type: Boolean, default: false }, // when there are only one or two
})
const status = computed(() => projectStatus(props.project.status))
const overdue = computed(() => isOverdue(props.project))
const left = computed(() => props.project.tasks_total - props.project.tasks_done)
const people = computed(() => {
  const n = props.project.members?.length ?? 0
  return n === 1 ? 'Just one person' : `${n} people`
})
</script>

<template>
  <li :class="['relative overflow-hidden bg-lane-soft text-fg', laneClass(project.color)]">
    <div class="absolute inset-0 origin-left bg-lane" :style="{ transform: `scaleX(${project.progress / 100})` }" aria-hidden="true"></div>
    <NuxtLink
      :to="`/projects/${project.id}`"
      :class="['group relative flex flex-col gap-3 px-4 py-5 focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-inset focus-visible:ring-fg sm:px-8 lg:flex-row lg:items-center lg:justify-between lg:gap-10', tall ? 'min-h-[180px] justify-center lg:min-h-[clamp(180px,27vh,300px)]' : 'lg:min-h-[112px]']"
    >
      <div class="min-w-0">
        <h2 class="break-words text-[28px] font-bold leading-none tracking-[-0.02em] underline-offset-4 group-hover:underline" :class="tall ? 'sm:text-[48px]' : 'sm:text-[34px]'">{{ project.name }}</h2>
        <p v-if="project.description" class="mt-2 line-clamp-1 max-w-2xl text-sm">{{ project.description }}</p>
      </div>
      <dl class="flex shrink-0 flex-wrap gap-x-9 gap-y-2 text-sm">
        <div v-if="project.status !== 'active'"><dt>Status</dt><dd class="font-semibold">{{ status.label }}</dd></div>
        <div><dt>Finished</dt><dd class="font-semibold tabular-nums">{{ project.tasks_total ? `${project.tasks_done} of ${project.tasks_total}` : 'No tasks yet' }}</dd></div>
        <div><dt>Team</dt><dd class="font-semibold">{{ people }}</dd></div>
        <div class="lg:w-32"><dt>{{ overdue ? 'Late, was due' : 'Finish by' }}</dt><dd :class="['font-semibold', overdue && 'underline decoration-2 underline-offset-4']">{{ formatDate(project.due_date) ?? 'No date' }}</dd></div>
      </dl>
      <span class="sr-only">{{ project.progress }}% done, {{ left }} to go</span>
    </NuxtLink>
  </li>
</template>
