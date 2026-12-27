<!--
  Tasks on a month calendar, by due date.
  - Wide screens: a month grid. Click a task to open it, drag it to another
    day to change its due date, or use a day's + to add a task due then
    (it shows on today, on the day you point at, and always on touch screens).
  - Phones: the month's days that have tasks, as a list.
  Done tasks are struck through; open tasks past their date are red.
  v-model:month is "YYYY-MM". Emits `open` (task), `create` (day) and
  `move` (task, day).
-->
<script setup>
const props = defineProps({
  tasks:       { type: Array, default: () => [] },
  month:       { type: String, required: true },
  showProject: { type: Boolean, default: false }, // tasks from several projects
  canCreate:   { type: Boolean, default: true },
  canMove:     { type: Boolean, default: true },
  savingIds:   { type: Set, default: () => new Set() },
  loading:     { type: Boolean, default: false },
  undated:     { type: Number, default: 0 },      // matching tasks with no due date
})
const emit = defineEmits(['update:month', 'open', 'create', 'move'])

const MAX_SHOWN = 3
const today = ref(localDate())
onMounted(() => { today.value = localDate() })

const days = computed(() => calendarDays(props.month))
const thisMonth = computed(() => calendarMonth() === props.month)

// Tasks by due day, open ones first
const byDay = computed(() => {
  const map = new Map()
  for (const t of props.tasks) {
    if (!t.due_on) continue
    if (!map.has(t.due_on)) map.set(t.due_on, [])
    map.get(t.due_on).push(t)
  }
  for (const list of map.values()) list.sort((a, b) => (a.status === 'done') - (b.status === 'done'))
  return map
})
const inMonth = day => day.startsWith(props.month)
const monthDays = computed(() => days.value.filter(d => inMonth(d) && byDay.value.has(d)))
const monthCount = computed(() => monthDays.value.reduce((n, d) => n + byDay.value.get(d).length, 0))

// A day showing all its tasks rather than the first few
const expanded = ref(new Set())
watch(() => props.month, () => { expanded.value = new Set() })
function toggle(day) {
  const next = new Set(expanded.value)
  next.has(day) ? next.delete(day) : next.add(day)
  expanded.value = next
}
const shown = day => {
  const list = byDay.value.get(day) ?? []
  return expanded.value.has(day) ? list : list.slice(0, MAX_SHOWN)
}

const isOverdue = t => t.status !== 'done' && t.due_on < today.value
function chipClass(t) {
  if (t.status === 'done') return 'bg-surface-2/60 text-muted line-through decoration-muted/60'
  if (isOverdue(t)) return 'bg-danger/10 font-semibold text-danger'
  return 'bg-lane-soft text-fg'
}
function describe(t) {
  return [
    t.code,
    props.showProject && t.project?.name,
    `${t.priority_label ?? t.priority} priority`,
    t.status === 'done' ? 'done' : isOverdue(t) ? 'late' : t.status_label,
  ].filter(Boolean).join(', ')
}
function dayName(day) {
  const n = byDay.value.get(day)?.length ?? 0
  return `${dayLabel(day)}${day === today.value ? ', today' : ''}, ${n ? `${n} ${n === 1 ? 'task' : 'tasks'}` : 'nothing due'}`
}

// Drag a task to another day (mouse), unless you're only a viewer on its project
const movable = t => props.canMove && canEditTask(t)
const dragging = ref(null)
const dropDay = ref(null)
function onDragStart(e, t) {
  if (!movable(t) || props.savingIds.has(t.id)) return e.preventDefault()
  dragging.value = t
  e.dataTransfer.effectAllowed = 'move'
  e.dataTransfer.setData('text/plain', t.code)
}
function onDragOver(e, day) {
  if (!dragging.value) return
  e.preventDefault()
  e.dataTransfer.dropEffect = 'move'
  dropDay.value = day
}
function onGridLeave(e) {
  if (!e.currentTarget.contains(e.relatedTarget)) dropDay.value = null
}
function onDrop(day) {
  const t = dragging.value
  onDragEnd()
  if (t && t.due_on !== day) emit('move', t, day)
}
function onDragEnd() {
  dragging.value = null
  dropDay.value = null
}
</script>

<template>
  <div class="space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h3 class="text-base font-bold text-fg" aria-live="polite">{{ monthLabel(month) }}</h3>
      <div class="flex items-center gap-1">
        <button type="button" class="btn-secondary" :disabled="thisMonth" @click="emit('update:month', calendarMonth())">Today</button>
        <button type="button" class="flex size-11 items-center justify-center rounded-full text-fg hover:bg-surface-2 hover:text-fg" aria-label="Previous month" @click="emit('update:month', shiftMonth(month, -1))">
          <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
        </button>
        <button type="button" class="flex size-11 items-center justify-center rounded-full text-fg hover:bg-surface-2 hover:text-fg" aria-label="Next month" @click="emit('update:month', shiftMonth(month, 1))">
          <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
        </button>
      </div>
    </div>

    <!-- Wide screens: the month grid -->
    <div :class="['hidden md:block overflow-hidden rounded-xl border border-border transition-opacity', loading && 'opacity-60']" :aria-busy="loading">
      <div class="grid grid-cols-7 border-b border-border bg-surface-2/50" aria-hidden="true">
        <span v-for="w in WEEKDAYS" :key="w" class="px-2 py-1.5 text-xs font-semibold text-muted">{{ w }}</span>
      </div>
      <div class="grid grid-cols-7 auto-rows-[minmax(7.5rem,auto)]" @dragleave="onGridLeave">
        <div
          v-for="(day, i) in days" :key="day"
          role="group" :aria-label="dayName(day)"
          :class="[
            'group/day flex min-w-0 flex-col gap-1 border-border p-1.5 transition-colors',
            i % 7 !== 6 && 'border-r', i < days.length - 7 && 'border-b',
            dropDay === day ? 'bg-accent/10 shadow-[inset_0_0_0_2px_rgb(var(--accent)/0.5)]' : inMonth(day) ? 'bg-surface' : 'bg-surface-2/30',
          ]"
          @dragover="onDragOver($event, day)"
          @drop.prevent="onDrop(day)"
        >
          <div class="flex items-center justify-between">
            <span
              :class="[
                'flex size-6 items-center justify-center rounded-full text-xs tabular-nums',
                day === today ? 'bg-sun font-semibold text-on-sun' : inMonth(day) ? 'text-fg' : 'text-muted',
              ]"
              aria-hidden="true"
            >{{ Number(day.slice(8)) }}</span>
            <button
              v-if="canCreate" type="button"
              :class="['flex size-6 items-center justify-center rounded-md text-muted hover:bg-surface-2 hover:text-fg focus-visible:opacity-100 group-hover/day:opacity-100 [@media(hover:none)]:-m-1 [@media(hover:none)]:size-9 [@media(hover:none)]:opacity-100', day !== today && 'opacity-0']"
              :aria-label="`New task due ${dayLabel(day)}`" title="New task due this day"
              @click="emit('create', day)"
            >
              <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
            </button>
          </div>
          <ul class="flex min-w-0 flex-col gap-1">
            <li v-for="t in shown(day)" :key="t.id" class="min-w-0">
              <button
                type="button"
                :draggable="movable(t) && !savingIds.has(t.id)"
                :class="[
                  'block w-full min-w-0 rounded-md px-1.5 py-1 text-left text-xs transition-colors',
                  t.project && laneClass(t.project.color), chipClass(t),
                  movable(t) && 'cursor-grab active:cursor-grabbing',
                  (dragging?.id === t.id || savingIds.has(t.id)) && 'opacity-40',
                ]"
                :title="`${t.code} ${t.title}${showProject && t.project ? ` · ${t.project.name}` : ''}`"
                @click="emit('open', t)"
                @dragstart="onDragStart($event, t)"
                @dragend="onDragEnd"
              >
                <span class="line-clamp-2 [overflow-wrap:anywhere]">{{ t.title }}</span>
                <span class="sr-only">, {{ describe(t) }}</span>
              </button>
            </li>
            <li v-if="(byDay.get(day)?.length ?? 0) > MAX_SHOWN">
              <button type="button" class="w-full rounded-md px-1.5 py-0.5 text-left text-xs font-medium text-muted hover:bg-surface-2 hover:text-fg" :aria-expanded="expanded.has(day)" @click="toggle(day)">
                {{ expanded.has(day) ? 'Show less' : `+${byDay.get(day).length - MAX_SHOWN} more` }}
              </button>
            </li>
          </ul>
        </div>
      </div>
    </div>

    <!-- Phones: the month's days with tasks -->
    <div :class="['md:hidden space-y-4 transition-opacity', loading && 'opacity-60']" :aria-busy="loading">
      <p v-if="!monthCount" class="rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted">
        {{ loading ? 'Loading…' : `Nothing due in ${monthLabel(month)}.` }}
      </p>
      <section v-for="day in monthDays" :key="day" class="space-y-1.5">
        <h4 :class="['flex items-center gap-2 text-xs font-bold', day === today ? 'text-accent-fg' : 'text-muted']">
          {{ dayLabel(day, 'short') }}
          <span v-if="day === today" class="rounded-full bg-accent/10 px-1.5">Today</span>
        </h4>
        <ul class="divide-y divide-border overflow-hidden rounded-xl border border-border bg-surface">
          <li v-for="t in byDay.get(day)" :key="t.id">
            <button type="button" :class="['flex min-h-12 w-full items-center gap-3 px-3 py-2.5 text-left', savingIds.has(t.id) && 'opacity-50']" @click="emit('open', t)">
              <span :class="['size-[9px] shrink-0 rounded-full bg-lane-strong', t.project && laneClass(t.project.color)]" aria-hidden="true"></span>
              <span class="min-w-0 flex-1">
                <span :class="['block truncate text-sm', t.status === 'done' ? 'text-muted line-through' : isOverdue(t) ? 'font-medium text-danger' : 'font-medium text-fg']">{{ t.title }}</span>
                <span class="block truncate text-xs text-muted">
                  <span class="font-mono">{{ t.code }}</span><template v-if="showProject && t.project"> · {{ t.project.name }}</template>
                  · {{ t.status === 'done' ? 'Done' : isOverdue(t) ? 'Late' : t.status_label }}
                </span>
              </span>
            </button>
          </li>
        </ul>
      </section>
    </div>

    <p v-if="undated" class="text-xs text-muted">
      {{ undated }} {{ undated === 1 ? 'task has' : 'tasks have' }} no due date, so {{ undated === 1 ? "it isn't" : "they aren't" }} on the calendar.
    </p>
  </div>
</template>
