<!--
  Home on wide screens: one full-width band per project, its open tasks as
  cards standing on their due day. Late tasks are inverted; late ones from
  before the first day shown wait in the first column. Picking a card selects
  it (v-model:selected is a task id); double-click opens it. Clicking an empty
  day emits `add` with the project and day (the keyboard has New task).
-->
<script setup>
const props = defineProps({
  projects: { type: Array, required: true },
  tasks:    { type: Array, required: true },
  today:    { type: String, required: true },
  myId:     { type: Number, default: null },
  assigneeId: { type: Number, default: null }, // for tasks added in a lane
})
const selected = defineModel('selected', { type: Number, default: null })
const emit = defineEmits(['open', 'add', 'added'])

// With few projects the lanes are taller, so the page doesn't look empty
const laneHeight = computed(() => ({ 1: 'clamp(260px, 42vh, 460px)', 2: 'clamp(180px, 25vh, 300px)' })[props.projects.length])

const DAYS = 13
const BEFORE = 4 // days shown before today
const UNDATED_SHOWN = 3

const start = ref(null) // the first day shown, once moved away from today
const first = computed(() => start.value ?? shiftDay(props.today, -BEFORE))
const days = computed(() => Array.from({ length: DAYS }, (_, i) => shiftDay(first.value, i)))
const last = computed(() => days.value[DAYS - 1])
const months = computed(() => [...new Set([first.value, last.value].map(d => monthLabel(d.slice(0, 7)).split(' ')[0]))].join(' / '))
const move = by => { start.value = shiftDay(first.value, by) }

const isWeekend = day => [0, 6].includes(weekday(day))
const todayIndex = computed(() => days.value.indexOf(props.today))

const expanded = ref(new Set()) // projects showing all their undated tasks
function toggle(id) {
  const next = new Set(expanded.value)
  next.has(id) ? next.delete(id) : next.add(id)
  expanded.value = next
}

const bands = computed(() => props.projects.map((project) => {
  const tasks = props.tasks.filter(t => t.project.id === project.id)
  const undated = tasks.filter(t => !t.due_on)
  const later = tasks.filter(t => t.due_on > last.value)
  const cards = tasks
    .filter(t => t.due_on && t.due_on <= last.value && (t.due_on >= first.value || (!start.value && t.due_on < props.today)))
    .map(t => ({ task: t, late: t.due_on < props.today, col: Math.max(days.value.indexOf(t.due_on), 0) + 1 }))
  return { project, open: tasks.length, cards, later, undated, undatedShown: expanded.value.has(project.id) ? undated : undated.slice(0, UNDATED_SHOWN) }
}))

const who = t => t.assignee ? (t.assignee.id === props.myId ? 'You' : t.assignee.name) : 'Nobody yet'
</script>

<template>
  <section aria-label="Timeline of open tasks by due date">
    <!-- Days -->
    <div class="timeline-grid items-end">
      <div class="pb-2 pl-8 text-sm text-muted">{{ months }}</div>
      <div class="grid grid-cols-[repeat(14,minmax(0,1fr))] text-sm">
        <div
          v-for="day in days" :key="day"
          :class="['whitespace-nowrap px-2 pb-2.5 pt-2', day === today ? 'bg-fg font-bold text-bg' : isWeekend(day) ? 'text-muted' : 'text-fg']"
        >{{ day === today ? 'Today' : `${WEEKDAYS[weekday(day)]} ${Number(day.slice(8))}` }}</div>
      </div>
      <div class="flex items-center justify-between pb-1 pl-3 pr-6 text-sm text-muted">
        <span>No date yet</span>
        <span class="flex">
          <button v-if="start" type="button" class="px-1.5 font-semibold text-fg underline underline-offset-4" @click="start = null">Today</button>
          <button type="button" class="flex size-9 items-center justify-center rounded-full text-fg hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg" aria-label="Show a week earlier" title="A week earlier" @click="move(-7)"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">chevron_left</span></button>
          <button type="button" class="flex size-9 items-center justify-center rounded-full text-fg hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg" aria-label="Show a week later" title="A week later" @click="move(7)"><span class="material-symbols-outlined text-[20px]" aria-hidden="true">chevron_right</span></button>
        </span>
      </div>
    </div>

    <div class="flex flex-col gap-[3px]">
      <section v-for="b in bands" :key="b.project.id" :aria-label="b.project.name" :class="['timeline-grid min-h-[106px] bg-lane text-fg', laneClass(b.project.color)]" :style="{ minHeight: laneHeight }">
        <div class="min-w-0 py-4 pl-8 pr-3">
          <h2 class="break-words text-xl font-bold leading-tight">
            <NuxtLink :to="`/projects/${b.project.id}`" class="hover:underline focus-visible:underline focus-visible:outline-none">{{ b.project.name }}</NuxtLink>
          </h2>
          <p class="mt-1 text-sm">{{ b.open }} open{{ b.project.status === 'on_hold' ? ', on hold' : '' }}</p>
        </div>

        <div class="relative">
          <!-- Weekends and today, behind the cards -->
          <div class="absolute inset-0 grid grid-cols-[repeat(14,minmax(0,1fr))]" aria-hidden="true">
            <button
              v-for="(day, i) in days" :key="day" type="button" tabindex="-1"
              :title="`Add a task due ${dayLabel(day, 'short')}`"
              :style="{ gridColumn: i + 1 }"
              class="group/day flex items-end justify-center pb-3"
              :class="i === todayIndex ? 'border-l-[3px] border-fg bg-white/40 dark:bg-white/[0.13]' : isWeekend(day) && 'bg-black/[0.07] dark:bg-black/20'"
              @click="emit('add', { project: b.project, day })"
            ><span class="material-symbols-outlined flex size-9 items-center justify-center rounded-full bg-bg text-[20px] opacity-0 transition-opacity group-hover/day:opacity-100">add</span></button>
          </div>
          <ul v-if="b.cards.length" class="pointer-events-none relative grid auto-rows-[minmax(78px,auto)] grid-flow-row-dense grid-cols-[repeat(14,minmax(0,1fr))] gap-y-1.5 py-3.5">
            <li v-for="c in b.cards" :key="c.task.id" :style="{ gridColumn: `${c.col} / span 2` }" class="min-w-0 px-1.5">
              <button
                type="button" :aria-pressed="selected === c.task.id"
                :class="[
                  'pointer-events-auto flex h-full w-full flex-col justify-between gap-1 rounded-xl bg-bg px-3 py-2 text-left text-fg transition-shadow focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-fg focus-visible:ring-offset-2 focus-visible:ring-offset-lane',
                  c.late ? 'late-card' : 'hover:shadow-[0_2px_10px_rgb(0_0_0/0.18)]',
                ]"
                :style="selected === c.task.id ? { boxShadow: '0 0 0 3px rgb(var(--lane)), 0 0 0 6px var(--pick)' } : undefined"
                @click="selected = c.task.id"
                @dblclick="emit('open', c.task)"
              >
                <span class="line-clamp-3 text-sm font-semibold leading-[1.2] [overflow-wrap:anywhere]"><span class="sr-only">{{ dayLabel(c.task.due_on, 'short') }}: </span>{{ c.task.title }}</span>
                <span class="line-clamp-2 text-xs leading-tight">{{ c.late ? `Late${c.task.due_on < first ? ` since ${shortDate(c.task.due_on)}` : ''}, ` : '' }}{{ who(c.task) }}</span>
              </button>
            </li>
          </ul>
          <!-- Starts at today's column, or as near as it fits -->
          <div v-if="wantsTasks(b.project, projects.length)" class="pointer-events-none relative grid grid-cols-[repeat(14,minmax(0,1fr))] py-3.5">
            <div class="pointer-events-auto px-1.5" :style="{ gridColumn: `${Math.min(Math.max(todayIndex, 0), 6) + 1} / span 8` }">
              <TaskQuickAdd :project="b.project" :today="today" :assignee-id="assigneeId" @added="emit('added', $event)" />
            </div>
          </div>
        </div>

        <div class="flex min-w-0 flex-col items-start gap-1.5 py-4 pl-3 pr-6 text-sm">
          <button
            v-for="t in b.undatedShown" :key="t.id" type="button" :aria-pressed="selected === t.id"
            :class="['line-clamp-2 text-left leading-tight underline-offset-4 [overflow-wrap:anywhere] hover:underline focus-visible:underline focus-visible:outline-none', selected === t.id && 'font-bold']"
            @click="selected = t.id" @dblclick="emit('open', t)"
          >{{ t.title }}</button>
          <button v-if="b.undated.length > UNDATED_SHOWN" type="button" class="font-semibold underline underline-offset-4" :aria-expanded="expanded.has(b.project.id)" @click="toggle(b.project.id)">
            {{ expanded.has(b.project.id) ? 'Show fewer' : `${b.undated.length - UNDATED_SHOWN} more` }}
          </button>
          <button v-if="b.later.length" type="button" class="mt-auto pt-1 text-left font-semibold underline underline-offset-4" @click="start = shiftDay(b.later[0].due_on, -1)">
            {{ b.later.length }} after {{ shortDate(last) }}
          </button>
        </div>
      </section>
      <NewProjectLane v-if="projects.length < 3" />
    </div>
  </section>
</template>

<style scoped>
.timeline-grid {
  display: grid;
  grid-template-columns: 180px minmax(0, 1fr) 190px;
  --pick: rgb(20 20 20);
}
:global(.dark .timeline-grid) { --pick: rgb(243 242 238); }
</style>
