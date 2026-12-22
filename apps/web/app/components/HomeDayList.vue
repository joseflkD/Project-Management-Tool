<!-- Home on phones and narrow windows: open tasks under each due day, on their project's color. -->
<script setup>
const props = defineProps({
  projects: { type: Array, required: true },
  tasks: { type: Array, required: true },
  today: { type: String, required: true },
  myId:  { type: Number, default: null },
  assigneeId: { type: Number, default: null }, // for tasks added here
})
const emit = defineEmits(['open', 'added'])
const sparse = computed(() => props.projects.length <= 3 ? props.projects.filter(p => wantsTasks(p, props.projects.length)) : [])

const NEAR = 8 // days ahead with their own heading; the rest go under "Later"
const groups = computed(() => {
  const map = new Map()
  for (const t of [...props.tasks].sort(byDue)) {
    if (!t.due_on) continue
    const key = t.due_on < props.today ? 'late' : t.due_on > shiftDay(props.today, NEAR) ? 'later' : t.due_on
    if (!map.has(key)) map.set(key, [])
    map.get(key).push(t)
  }
  return [...map].map(([key, tasks]) => ({ key, tasks, label: heading(key) }))
})
function heading(key) {
  if (key === 'late') return 'Late'
  if (key === 'later') return 'Later'
  if (key === props.today) return 'Today'
  if (key === shiftDay(props.today, 1)) return 'Tomorrow'
  return dayLabel(key).replace(/,.*/, ` ${Number(key.slice(8))}`) // "Thursday 24"
}
const undated = computed(() => props.tasks.filter(t => !t.due_on))
const showUndated = ref(false)

const who = t => t.assignee ? (t.assignee.id === props.myId ? 'You' : t.assignee.name) : 'Nobody yet'
const when = (t, key) => key === 'late' ? `, was ${shortDate(t.due_on)}` : key === 'later' ? `, ${shortDate(t.due_on)}` : ''
const all = computed(() => showUndated.value ? [...groups.value, { key: 'none', tasks: undated.value, label: 'No date yet' }] : groups.value)
</script>

<template>
  <div>
    <section v-for="g in all" :key="g.key" :aria-label="g.label">
      <h2 :class="['flex items-baseline justify-between px-4 py-2 text-base font-bold sm:px-8', g.key === 'late' ? 'bg-fg text-bg' : 'pt-5 text-fg']">
        {{ g.label }} <span class="text-sm font-normal tabular-nums">{{ g.tasks.length }}</span>
      </h2>
      <ul class="flex flex-col gap-[3px]">
        <li v-for="t in g.tasks" :key="t.id" :class="laneClass(t.project.color)">
          <button type="button" class="flex min-h-[60px] w-full items-center gap-3 bg-lane px-4 py-2.5 text-left text-fg focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-inset focus-visible:ring-fg sm:px-8" @click="emit('open', t)">
            <span class="min-w-0 flex-1">
              <span class="block font-semibold leading-tight [overflow-wrap:anywhere]">{{ t.title }}</span>
              <span class="mt-0.5 block truncate text-xs">{{ who(t) }}{{ when(t, g.key) }}, {{ t.project.name }}</span>
            </span>
            <span class="material-symbols-outlined text-[22px]" aria-hidden="true">chevron_right</span>
          </button>
        </li>
      </ul>
    </section>
    <div v-if="undated.length" class="px-4 pt-3 sm:px-8">
      <button type="button" class="link-button -ml-2" :aria-expanded="showUndated" @click="showUndated = !showUndated">
        {{ showUndated ? 'Hide tasks with no date' : `${undated.length} ${undated.length === 1 ? 'task has' : 'tasks have'} no date yet` }}
      </button>
    </div>

    <!-- Lanes with little in them -->
    <div v-if="sparse.length || projects.length < 3" :class="['flex flex-col gap-[3px]', tasks.length && 'mt-6']">
      <section v-for="p in sparse" :key="p.id" :aria-label="p.name" :class="['bg-lane px-4 py-5 sm:px-8', laneClass(p.color)]">
        <h2 class="mb-3 text-xl font-bold leading-tight text-fg"><NuxtLink :to="`/projects/${p.id}`" class="hover:underline">{{ p.name }}</NuxtLink></h2>
        <TaskQuickAdd :project="p" :today="today" :assignee-id="assigneeId" @added="emit('added', $event)" />
      </section>
      <NewProjectLane v-if="projects.length < 3" />
    </div>
  </div>
</template>
