<!--
  One task on its project's page, running its own lane: the color behind it
  reaches as far as the task has got. On wide screens (lg) the task is a card
  standing in its stage's column; on phones it's a row with the stage named.
  Needs a lane-* class on a parent. The arrow moves it to the next stage;
  `change` and `delete` come from the ⋯ menu.
-->
<script setup>
const props = defineProps({
  task:     { type: Object, required: true },
  saving:   { type: Boolean, default: false },
  compact:  { type: Boolean, default: false },
  dragging: { type: Boolean, default: false },
})
const emit = defineEmits(['open', 'change', 'delete', 'dragstart', 'dragend'])

const stage = computed(() => Math.max(TASK_COLUMNS.findIndex(c => c.value === props.task.status), 0))
const done = computed(() => props.task.status === 'done')
const { user } = useAuth()
const who = computed(() => props.task.assignee ? (props.task.assignee.id === user.value?.id ? 'You' : props.task.assignee.name) : 'Nobody yet')
const today = useToday()
const late = computed(() => isTaskLate(props.task, today.value))
const next = computed(() => TASK_COLUMNS[stage.value + 1])
const fill = computed(() => (done.value ? 1 : (stage.value + 0.5) / TASK_COLUMNS.length))
const pressing = computed(() => !done.value && ['high', 'urgent'].includes(props.task.priority))

// Not disabled while saving, which would drop keyboard focus; extra presses are ignored
function step() {
  if (!props.saving) emit('change', { status: done.value ? 'in_progress' : next.value.value })
}
</script>

<template>
  <li
    :data-task-id="task.id" :data-status="task.status"
    :class="['group/lane relative overflow-hidden bg-lane-soft', compact ? 'lg:py-1' : 'lg:py-2']"
  >
    <div
      class="absolute inset-0 origin-left bg-lane transition-transform duration-[250ms] ease-in-out-strong"
      :style="{ transform: `scaleX(${fill})` }" aria-hidden="true"
    ></div>

    <div
      class="relative transition-transform duration-[250ms] ease-in-out-strong lg:w-1/4 lg:pl-5 lg:pr-3 lg:[transform:translateX(var(--stage))]"
      :style="{ '--stage': `${stage * 100}%` }"
    >
      <div
        draggable="true"
        :class="[
          'flex cursor-pointer items-center gap-1 pl-4 pr-2 transition-opacity sm:pl-8 lg:rounded-xl lg:bg-bg lg:pl-3.5 lg:pr-1',
          compact ? 'min-h-12 py-1 lg:min-h-10 lg:py-0' : 'min-h-[72px] py-2 lg:min-h-[60px]',
          late && 'late-card',
          (dragging || saving) && 'opacity-60',
        ]"
        @click="emit('open')"
        @dragstart="emit('dragstart', $event)"
        @dragend="emit('dragend')"
      >
        <div class="min-w-0 flex-1">
          <p :class="['font-semibold leading-tight text-fg', compact ? 'truncate text-sm' : 'text-base leading-[1.25]']">
            <button type="button" class="text-left hover:underline focus-visible:underline focus-visible:outline-none" :title="compact ? task.title : undefined" @click.stop="emit('open')"><template v-if="task.type === 'bug'"><span class="material-symbols-outlined mr-1 align-[-3px] text-[17px]" title="Bug" aria-hidden="true">bug_report</span><span class="sr-only">Bug: </span></template>{{ task.title }}</button>
          </p>
          <p :class="['mt-0.5 flex flex-wrap items-center gap-x-2.5 text-xs text-fg', compact && 'lg:hidden']">
            <span>
              <b class="font-semibold lg:hidden">{{ task.status_label }}, </b>{{ who }}, <span :class="late && 'font-semibold'">{{ duePhrase(task, today) }}</span>
            </span>
            <span v-if="pressing" class="flex items-center gap-0.5 font-semibold capitalize"><span class="material-symbols-outlined text-[15px]" aria-hidden="true">{{ task.priority === 'urgent' ? 'keyboard_double_arrow_up' : 'keyboard_arrow_up' }}</span>{{ task.priority }}<span class="sr-only"> priority</span></span>
            <TaskCounts :task="task" />
          </p>
          <TaskLabelChips v-if="!compact" :labels="task.labels ?? []" class="mt-1" />
        </div>

        <TaskActionsMenu :task="task" :disabled="saving" @open="emit('open')" @change="emit('change', $event)" @delete="emit('delete')" />
        <button
          type="button"
          class="flex size-11 shrink-0 items-center justify-center rounded-full text-fg transition-colors hover:bg-fg/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg max-lg:bg-bg"
          :aria-label="done ? `Reopen ${task.title}` : `Move ${task.title} to ${next.label}`"
          :title="done ? 'Reopen' : `Move to ${next.label}`"
          @click.stop="step"
        >
          <span class="material-symbols-outlined text-[24px]" aria-hidden="true">{{ done ? 'undo' : 'chevron_right' }}</span>
        </button>
      </div>
    </div>
  </li>
</template>
