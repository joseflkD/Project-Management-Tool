<!--
  One task in a list, the same everywhere: a circle to mark it done, its
  title, its project with how far it has got, who has it and when it's due.
  Put rows in a <ul> inside a .task-list (assets/css/main.css), which decides
  between one line and two. The ⋯ menu shows on hover; opening the task
  offers the same.
-->
<script setup>
const props = defineProps({
  task:        { type: Object, required: true },
  today:       { type: String, required: true },
  current:     { type: Boolean, default: false }, // it's the open one
  highlight:   { type: Boolean, default: false }, // point it out for a moment
  saving:      { type: Boolean, default: false },
  hideProject: { type: Boolean, default: false },
  hideWho:     { type: Boolean, default: false },
})
const emit = defineEmits(['open', 'change', 'delete'])

const { user } = useAuth()
const done = computed(() => props.task.status === 'done')
const editable = computed(() => canEditTask(props.task))
const late = computed(() => isTaskLate(props.task, props.today))
const who = computed(() => assigneeLabel(props.task, user.value?.id))
const pressing = computed(() => !done.value && ['high', 'urgent'].includes(props.task.priority))

// Not disabled while saving, which would drop keyboard focus; extra presses are ignored
function toggle() {
  if (!props.saving) emit('change', { status: done.value ? 'todo' : 'done' })
}
</script>

<template>
  <li
    :data-task-id="task.id" :data-current="current ? '' : undefined"
    :class="['task-row group/row', task.project && laneClass(task.project.color), (current || highlight) && 'bg-soft', saving && 'opacity-60']"
  >
    <!-- Only looking: how it stands, nothing to press -->
    <span v-if="!editable" class="flex h-12 w-11 shrink-0 items-center justify-center">
      <svg v-if="done" class="text-accent-fg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 12.5l4 4 8-9" /></svg>
      <span v-else class="size-1.5 rounded-full bg-muted" aria-hidden="true"></span>
      <span v-if="done" class="sr-only">Done</span>
    </span>
    <button
      v-else type="button" class="group/tick flex h-12 w-11 shrink-0 items-center justify-center rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-fg"
      :aria-label="done ? `Reopen ${task.title}` : `Mark done: ${task.title}`" :title="done ? 'Reopen' : 'Mark done'"
      @click="toggle"
    >
      <span
        :class="['flex size-5 items-center justify-center rounded-full border-[1.75px] transition-colors', done ? 'border-accent bg-accent text-bg' : 'border-muted text-transparent group-hover/tick:border-accent group-hover/tick:text-accent']"
        aria-hidden="true"
      ><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M6 12.5l4 4 8-9" /></svg></span>
    </button>
    <button type="button" class="task-open" :aria-current="current ? 'true' : undefined" @click="emit('open')">
      <span :class="['task-title', current && 'font-semibold', done && 'text-muted line-through']">
        <template v-if="task.type === 'bug'"><span class="material-symbols-outlined mr-1 align-[-3px] text-[17px] text-muted" title="Bug" aria-hidden="true">bug_report</span><span class="sr-only">Bug: </span></template>{{ task.title }}<span v-if="pressing" class="ml-2 whitespace-nowrap text-sm font-normal capitalize text-muted">{{ task.priority }}<span class="sr-only"> priority</span></span>
      </span>
      <span class="task-meta">
        <span v-if="!hideProject && task.project" class="task-project"><StageBar :status="task.status" /><span class="truncate">{{ task.project.name }}</span></span>
        <span v-if="!hideWho" class="task-who" :title="who">{{ who }}</span>
        <span :class="['task-due', late ? 'font-semibold text-danger' : !done && task.due_on === today ? 'font-semibold text-fg' : 'text-muted']">{{ dueLabel(task, today) }}</span>
      </span>
    </button>
    <span class="task-more w-10 shrink-0 opacity-0 transition-opacity focus-within:opacity-100 group-hover/row:opacity-100 has-[[aria-expanded=true]]:opacity-100 [@media(hover:none)]:opacity-100">
      <TaskActionsMenu :task="task" :disabled="saving" @open="emit('open')" @change="emit('change', $event)" @delete="emit('delete')" />
    </span>
  </li>
</template>
