<!--
  One task in My Tasks: a done checkbox, the title, where it belongs, its
  labels and its checklist, comment and file counts, then priority, a status picker, the due (or completed) date and the ⋯
  actions menu (`change` and `delete` are passed on from TaskActionsMenu).
-->
<script setup>
const props = defineProps({
  task:   { type: Object, required: true },
  saving: { type: Boolean, default: false },
})
const emit = defineEmits(['status', 'open', 'change', 'delete'])

const done = computed(() => props.task.status === 'done')
const priorityTone = computed(() => TONE_CLASSES[PRIORITY_TONES[props.task.priority] ?? 'muted'])

const due = computed(() => {
  if (done.value) {
    return props.task.completed_at ? { text: `Done ${shortDate(props.task.completed_at)}`, cls: 'text-success' } : null
  }
  const on = props.task.due_on
  if (!on) return null
  if (on < localDate()) return { text: `Overdue · ${shortDate(on)}`, cls: 'text-danger font-semibold' }
  if (on === localDate()) return { text: 'Today', cls: 'text-warning font-semibold' }
  if (on === localDate(1)) return { text: 'Tomorrow', cls: 'text-fg' }
  return { text: shortDate(on), cls: 'text-muted' }
})

function toggle() {
  emit('status', done.value ? 'todo' : 'done')
}
</script>

<template>
  <li :class="['flex flex-wrap sm:flex-nowrap items-center gap-x-3 gap-y-2 px-4 py-3 transition-colors hover:bg-surface-2/40', saving && 'opacity-60']">
    <button
      type="button"
      :disabled="saving"
      :aria-label="done ? `Reopen ${task.code}` : `Mark ${task.code} as done`"
      :aria-pressed="done"
      :class="[
        'flex size-5 shrink-0 items-center justify-center rounded-full border-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent',
        done ? 'border-success bg-success text-white' : 'border-muted/60 text-transparent hover:border-success hover:text-success/70',
      ]"
      @click="toggle"
    >
      <span class="material-symbols-outlined text-[14px] font-bold" aria-hidden="true">check</span>
    </button>

    <div class="min-w-0 flex-1 basis-[calc(100%-2rem)] sm:basis-auto">
      <p :class="['text-sm font-medium leading-snug', done ? 'text-muted line-through' : 'text-fg']">
        <template v-if="task.type === 'bug'"><span class="material-symbols-outlined align-[-3px] mr-1 text-[16px] text-danger" title="Bug" aria-hidden="true">bug_report</span><span class="sr-only">Bug: </span></template>
        <button type="button" class="text-left hover:text-accent-fg hover:underline focus-visible:outline-none focus-visible:underline" @click="emit('open')">{{ task.title }}</button>
      </p>
      <p class="mt-0.5 flex items-center gap-1.5 text-xs text-muted min-w-0">
        <span class="font-mono font-semibold text-accent-fg">{{ task.code }}</span>
        <span aria-hidden="true">·</span>
        <NuxtLink :to="`/projects/${task.project.id}`" class="truncate hover:text-fg hover:underline">{{ task.project.name }}</NuxtLink>
        <TaskCounts :task="task" class="ml-1.5" />
      </p>
      <TaskLabelChips :labels="task.labels ?? []" class="mt-1.5" />
    </div>

    <div class="flex w-full sm:w-auto items-center gap-2 pl-8 sm:pl-0 shrink-0">
      <span :class="['rounded border px-1.5 text-[11px] font-semibold capitalize', priorityTone.soft]">{{ task.priority }}</span>
      <label class="sr-only" :for="`status-${task.id}`">Status of {{ task.code }}</label>
      <select
        :id="`status-${task.id}`"
        :disabled="saving"
        class="rounded-md border border-border bg-surface-2 py-1 pl-2 pr-7 text-xs text-fg focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent"
        @change="emit('status', $event.target.value)"
      >
        <!-- `selected` per option: a `value` on the select is set before its options exist -->
        <option v-for="s in TASK_COLUMNS" :key="s.value" :value="s.value" :selected="s.value === task.status">{{ s.label }}</option>
      </select>
      <span v-if="due" :class="['ml-auto sm:ml-0 sm:w-28 text-right text-xs whitespace-nowrap', due.cls]">{{ due.text }}</span>
      <span v-else class="ml-auto sm:ml-0 sm:w-28 text-right text-xs text-muted/60">—</span>
      <TaskActionsMenu :task="task" :disabled="saving" @open="emit('open')" @change="emit('change', $event)" @delete="emit('delete')" />
    </div>
  </li>
</template>
