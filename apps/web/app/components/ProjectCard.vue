<script setup>
const props = defineProps({
  project: { type: Object, required: true },
})
const status = computed(() => projectStatus(props.project.status))
const overdue = computed(() => isOverdue(props.project))
const shownMembers = computed(() => (props.project.members ?? []).slice(0, 4))
const extraMembers = computed(() => Math.max((props.project.members?.length ?? 0) - 4, 0))
</script>

<template>
  <NuxtLink
    :to="`/projects/${project.id}`"
    class="group flex flex-col gap-4 rounded-xl border border-border bg-surface p-5 transition-colors hover:border-accent/40 hover:bg-surface-2/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent"
  >
    <div class="flex items-start justify-between gap-3">
      <div class="flex items-center gap-3 min-w-0">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-accent/10 font-mono text-xs font-bold text-accent-fg">{{ project.key }}</span>
        <div class="min-w-0">
          <h3 class="truncate font-semibold text-fg group-hover:text-accent-fg transition-colors">{{ project.name }}</h3>
          <p class="text-xs text-muted truncate">{{ project.owner ? `Owner: ${project.owner.name}` : 'No owner' }}</p>
        </div>
      </div>
      <span :class="['shrink-0 rounded-md border px-2 py-0.5 text-[11px] font-semibold', TONE_CLASSES[status.tone].soft]">{{ status.label }}</span>
    </div>

    <p class="text-sm text-muted line-clamp-2 min-h-[2.5rem]">{{ project.description || 'No description.' }}</p>

    <div class="flex flex-col gap-1.5">
      <div class="flex justify-between text-xs">
        <span class="text-muted">{{ project.tasks_done }} of {{ project.tasks_total }} tasks done</span>
        <span class="font-semibold text-fg">{{ project.progress }}%</span>
      </div>
      <div class="h-1.5 overflow-hidden rounded-full bg-surface-2" role="progressbar" :aria-valuenow="project.progress" aria-valuemin="0" aria-valuemax="100" :aria-label="`${project.name} progress`">
        <div class="h-full rounded-full bg-accent transition-all" :style="{ width: project.progress + '%' }"></div>
      </div>
    </div>

    <div class="mt-auto flex items-center justify-between gap-3">
      <div class="flex -space-x-2">
        <span
          v-for="m in shownMembers"
          :key="m.id"
          :title="m.name"
          class="flex size-7 items-center justify-center rounded-full bg-surface-2 text-[11px] font-semibold text-fg ring-2 ring-surface"
        >{{ initials(m.name) }}</span>
        <span v-if="extraMembers" class="flex size-7 items-center justify-center rounded-full bg-surface-2 text-[11px] font-semibold text-muted ring-2 ring-surface">+{{ extraMembers }}</span>
      </div>
      <span v-if="project.due_date" :class="['flex items-center gap-1 text-xs', overdue ? 'text-danger font-semibold' : 'text-muted']">
        <span class="material-symbols-outlined text-[15px]" aria-hidden="true">{{ overdue ? 'event_busy' : 'event' }}</span>
        {{ overdue ? 'Overdue · ' : 'Due ' }}{{ formatDate(project.due_date) }}
      </span>
    </div>
  </NuxtLink>
</template>
