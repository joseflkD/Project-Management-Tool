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

const today = useToday()
const due = computed(() => {
  if (done.value) return props.task.completed_at ? `Finished ${shortDate(props.task.completed_at)}` : null
  const on = props.task.due_on
  if (!on) return null
  if (on < today.value) return `Late, was ${shortDate(on)}`
  if (on === today.value) return 'Today'
  if (on === shiftDay(today.value, 1)) return 'Tomorrow'
  return shortDate(on)
})

function toggle() {
  emit('status', done.value ? 'todo' : 'done')
}
</script>

<template>
  <li :class="['flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3 text-fg sm:flex-nowrap sm:px-8', laneClass(task.project.color), done ? 'bg-lane-soft' : 'bg-lane', saving && 'opacity-60']">
    <button
      type="button"
      :disabled="saving"
      :aria-label="done ? `Reopen ${task.code}` : `Mark ${task.code} as done`"
      :aria-pressed="done"
      :class="[
        'relative flex size-7 shrink-0 items-center justify-center rounded-full border-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg focus-visible:ring-offset-2 focus-visible:ring-offset-lane after:absolute after:-inset-2',
        done ? 'border-fg bg-fg text-bg' : 'border-fg text-transparent hover:bg-bg hover:text-fg',
      ]"
      @click="toggle"
    >
      <span class="material-symbols-outlined text-[18px] font-bold" aria-hidden="true">check</span>
    </button>

    <div class="min-w-0 flex-1 basis-[calc(100%-2.5rem)] sm:basis-auto">
      <p :class="['font-semibold leading-snug', done && 'line-through']">
        <button type="button" class="text-left hover:underline focus-visible:outline-none focus-visible:underline" @click="emit('open')"><template v-if="task.type === 'bug'"><span class="material-symbols-outlined align-[-3px] mr-1 text-[17px]" title="Bug" aria-hidden="true">bug_report</span><span class="sr-only">Bug: </span></template>{{ task.title }}</button>
      </p>
      <p class="mt-0.5 flex items-center gap-1.5 text-xs min-w-0">
        <span class="font-semibold tabular-nums">{{ task.code }}</span>
        <span aria-hidden="true">·</span>
        <NuxtLink :to="`/projects/${task.project.id}`" class="truncate hover:underline">{{ task.project.name }}</NuxtLink>
        <span v-if="['high', 'urgent'].includes(task.priority)" class="shrink-0 font-bold capitalize sm:hidden">, {{ task.priority }}<span class="sr-only"> priority</span></span>
        <TaskCounts :task="task" class="ml-1.5" />
      </p>
      <TaskLabelChips :labels="task.labels ?? []" class="mt-1.5" />
    </div>

    <div class="flex w-full sm:w-auto items-center gap-2 pl-10 sm:pl-0 shrink-0">
      <span :class="['hidden text-xs capitalize sm:block sm:w-16', ['high', 'urgent'].includes(task.priority) ? 'font-bold' : 'font-normal']">{{ task.priority }}</span>
      <label class="sr-only" :for="`status-${task.id}`">Status of {{ task.code }}</label>
      <select
        :id="`status-${task.id}`"
        :disabled="saving"
        class="min-h-10 rounded-full border-0 bg-bg py-1 pl-3.5 pr-9 text-sm text-fg focus:outline-none focus:ring-2 focus:ring-fg"
        @change="emit('status', $event.target.value)"
      >
        <!-- `selected` per option: a `value` on the select is set before its options exist -->
        <option v-for="s in TASK_COLUMNS" :key="s.value" :value="s.value" :selected="s.value === task.status">{{ s.label }}</option>
      </select>
      <span v-if="due" class="ml-auto whitespace-nowrap text-right text-xs font-semibold sm:ml-0 sm:w-36">{{ due }}</span>
      <span v-else class="ml-auto sm:ml-0 sm:w-36 text-right text-xs">No date</span>
      <TaskActionsMenu :task="task" :disabled="saving" @open="emit('open')" @change="emit('change', $event)" @delete="emit('delete')" />
    </div>
  </li>
</template>
