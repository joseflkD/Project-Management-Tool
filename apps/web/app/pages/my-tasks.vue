<script setup>
definePageMeta({ middleware: 'auth' })
useHead({ title: 'My tasks – Tasklane' })

const route = useRoute()
const router = useRouter()
const apiBase = useRuntimeConfig().public.apiBase
const headers = useApiHeaders()
const { request } = useApi()
const { user } = useAuth()
const today = useToday()
const { counts, refresh: refreshCounts } = useMyTaskCounts()

// Open or done, kept in the URL (?tab=done) so it survives a reload
const tab = ref(route.query.tab === 'done' ? 'done' : 'open')

// deep: tasks are changed in place when you tick them off or pick a status
const open = useFetch('/tasks/my', { baseURL: apiBase, headers, default: () => [], deep: true })
const done = useFetch('/tasks/my', { baseURL: apiBase, headers, query: { status: 'done' }, default: () => [], deep: true, immediate: tab.value === 'done' })
const current = computed(() => (tab.value === 'done' ? done : open))

onMounted(refreshCounts)

// Reload a list when you switch to it, so tasks changed on the other tab move over
watch(tab, () => {
  current.value.refresh()
  refreshCounts()
})

// List or calendar, and the calendar's month, kept in the URL (?view=calendar&month=2027-03)
const calendarView = computed(() => route.query.view === 'calendar')
const month = computed(() => calendarMonth(route.query.month))
// One menu for both: open tasks, done ones, or the calendar with either
function show(value) {
  if (value !== 'calendar') tab.value = value
  router.replace({ query: { view: value === 'calendar' ? 'calendar' : undefined, tab: tab.value === 'done' ? 'done' : undefined } })
}
function setMonth(value) {
  router.replace({ query: { ...route.query, month: value === calendarMonth() ? undefined : value } })
}

// The calendar shows open and done tasks due in the weeks on screen
const calendar = reactive({ tasks: [], loading: false, failed: false })
async function loadCalendar() {
  const days = calendarDays(month.value)
  const wanted = month.value
  calendar.loading = true
  calendar.failed = false
  try {
    const list = await request('/tasks/my', { query: { from: days[0], to: days[days.length - 1] } })
    if (wanted === month.value) calendar.tasks = list
  } catch {
    if (wanted === month.value) calendar.failed = true
  } finally {
    if (wanted === month.value) calendar.loading = false
  }
}
watch([calendarView, month], ([on]) => { if (on) loadCalendar() })
onMounted(() => { if (calendarView.value) loadCalendar() })

// A task added from the top bar: the lists reload by themselves, the calendar here
const { version: tasksVersion } = useTasksChanged()
watch(tasksVersion, () => { if (calendarView.value) loadCalendar() })

// Filters
const projectId = ref('')
const labelId = ref('')
const projects = computed(() => {
  const byId = new Map()
  for (const t of [...open.data.value, ...done.data.value, ...calendar.tasks]) byId.set(t.project.id, t.project)
  return [...byId.values()].sort((a, b) => a.name.localeCompare(b.name))
})
// Labels on your tasks, grouped by project (each project has its own), in
// the chosen project only when one is picked
const labelGroups = computed(() => {
  const byProject = new Map()
  for (const t of [...open.data.value, ...done.data.value, ...calendar.tasks]) {
    if (projectId.value && t.project.id !== Number(projectId.value)) continue
    for (const l of t.labels ?? []) {
      if (!byProject.has(t.project.id)) byProject.set(t.project.id, { project: t.project, labels: new Map() })
      byProject.get(t.project.id).labels.set(l.id, l)
    }
  }
  return [...byProject.values()]
    .sort((a, b) => a.project.name.localeCompare(b.project.name))
    .map(g => ({ project: g.project, labels: [...g.labels.values()].sort((a, b) => a.name.localeCompare(b.name)) }))
})
// A label from another project can't match once a project is picked
watch(projectId, () => {
  if (labelId.value && !labelGroups.value.some(g => g.labels.some(l => l.id === Number(labelId.value)))) labelId.value = ''
})
function clearFilters() {
  projectId.value = ''
  labelId.value = ''
}
function matches(t) {
  return !isHidden(t.id)
    && (!projectId.value || t.project.id === Number(projectId.value))
    && (!labelId.value || t.labels?.some(l => l.id === Number(labelId.value)))
}
const visible = computed(() => current.value.data.value.filter(matches))
const calendarTasks = computed(() => calendar.tasks.filter(matches))
const undatedOpen = computed(() => open.data.value.filter(t => !t.due_on && matches(t)).length)

const filtered = computed(() => !!projectId.value || !!labelId.value)

// Open tasks grouped by when they're due. One you've just ticked off is gone
// from here at once; the notice at the bottom can bring it back.
const groups = computed(() => DUE_GROUPS
  .map(g => ({ ...g, tasks: visible.value.filter(t => t.status !== 'done' && dueGroup(t.due_on, today.value) === g.key) }))
  .filter(g => g.tasks.length))

// With little on your list, offer open tasks that nobody has yet
const { data: timeline, refresh: refreshTimeline } = useFetch('/timeline', { baseURL: apiBase, headers, immediate: false, deep: true })
const openLoaded = useLoadedOnce(open.pending)
const roomForMore = computed(() => tab.value === 'open' && !calendarView.value && !filtered.value
  && openLoaded.value && !open.error.value && open.data.value.length < 3)
watch([roomForMore, open.data], ([yes]) => { if (yes) refreshTimeline() })
onMounted(() => { if (roomForMore.value) refreshTimeline() })
const unclaimed = computed(() => (roomForMore.value ? timeline.value?.tasks ?? [] : []).filter(t => !t.assignee && canEditTask(t) && t.status !== 'done' && !isHidden(t.id)))
async function take(task) {
  if (!await change(task, { assignee_id: user.value.id })) return
  // Its button is gone: keep keyboard focus nearby
  await nextTick()
  document.getElementById('unclaimed-heading')?.focus()
}

// Changing a task, here or in its panel
async function reload() {
  await Promise.all([current.value.refresh(), refreshCounts(), calendarView.value && loadCalendar(), timeline.value && refreshTimeline()])
}
const { saving, error, finished, change, undoFinish, forgetFinished } = useTaskChanges(reload, () => open.data.value)

// Deleting can be undone for a few seconds
const { pending: pendingDelete, error: undoError, isHidden, remove, undo } = useUndoableDelete()
function deleteTask(task) {
  if (openedTask.value?.id === task.id) close({ refocus: false })
  forgetFinished(task.id)
  remove(task, { onDeleted: reload })
}

// The open task, beside the list
const { task: openedTask, open: openTask, close } = useOpenTask(computed(() => [...calendarTasks.value, ...visible.value, ...unclaimed.value]))
function finishOpened() {
  const t = openedTask.value
  close({ refocus: false })
  change(t, { status: 'done' })
}

// A new task, assigned to you, due on a day if given
const dialog = reactive({ open: false, dueDate: '' })
const newTaskOn = (day = '') => Object.assign(dialog, { open: true, dueDate: day })
async function onAdded() {
  dialog.open = false
  await reload()
}

</script>

<template>
  <div class="flex items-start">
    <div class="page min-w-0 flex-1">
      <div :class="!calendarView && 'max-w-[840px]'">
        <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
          <div>
            <h1 class="page-title">My tasks</h1>
            <p class="mt-1 text-base text-muted">
              {{ counts?.open ? `${counts.open} open` : 'Nothing open' }}<span v-if="counts?.overdue" class="font-semibold text-danger">, {{ counts.overdue }} late</span>
            </p>
          </div>
          <button type="button" class="btn-primary max-lg:hidden" @click="newTaskOn()">New task</button>
        </div>

        <div class="mt-5 flex flex-wrap items-center gap-2">
          <select aria-label="Show" class="field-input filter" @change="show($event.target.value)">
            <option value="open" :selected="!calendarView && tab === 'open'">Open</option>
            <option value="done" :selected="!calendarView && tab === 'done'">Done</option>
            <option value="calendar" :selected="calendarView">Calendar</option>
          </select>
          <template v-if="calendarView || filtered || current.data.value.length > 2">
            <select v-if="projects.length > 1 || projectId" v-model="projectId" aria-label="Project" class="field-input filter">
              <option value="">All projects</option>
              <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
            </select>
            <select v-if="labelGroups.length || labelId" v-model="labelId" aria-label="Label" class="field-input filter">
              <option value="">Any label</option>
              <template v-if="labelGroups.length === 1">
                <option v-for="l in labelGroups[0].labels" :key="l.id" :value="l.id">{{ l.name }}</option>
              </template>
              <optgroup v-for="g in labelGroups" v-else :key="g.project.id" :label="g.project.name">
                <option v-for="l in g.labels" :key="l.id" :value="l.id">{{ l.name }}</option>
              </optgroup>
            </select>
            <button v-if="filtered" type="button" class="link-button" @click="clearFilters">Clear filters</button>
          </template>
        </div>

        <div class="mt-7">
        <!-- Calendar -->
        <template v-if="calendarView">
          <div v-if="calendar.failed" class="flex flex-col items-center gap-3 rounded-xl border border-danger/30 bg-danger/5 p-10 text-center">
            <span class="material-symbols-outlined text-4xl text-danger" aria-hidden="true">cloud_off</span>
            <p class="text-fg font-medium">Couldn't load your calendar.</p>
            <button class="btn-secondary" @click="loadCalendar()">Try again</button>
          </div>
          <TaskCalendar
            v-else
            :tasks="calendarTasks"
            :month="month"
            show-project
            :saving-ids="saving"
            :loading="calendar.loading"
            :undated="undatedOpen"
            @update:month="setMonth"
            @open="openTask"
            @create="newTaskOn"
            @move="(task, day) => change(task, { due_date: day })"
          />
        </template>

        <!-- Loading -->
        <div v-else-if="current.pending.value && !current.data.value.length" class="card space-y-3">
          <div v-for="n in 4" :key="n" class="h-10 animate-pulse rounded-[10px] bg-surface-2"></div>
        </div>

        <!-- Failed -->
        <div v-else-if="current.error.value" class="flex flex-col items-center gap-3 rounded-xl border border-danger/30 bg-danger/5 p-10 text-center">
          <span class="material-symbols-outlined text-4xl text-danger" aria-hidden="true">cloud_off</span>
          <p class="text-fg font-medium">Couldn't load your tasks.</p>
          <button class="btn-secondary" @click="current.refresh()">Try again</button>
        </div>

        <!-- Nothing at all -->
        <div v-else-if="!current.data.value.length" class="card">
          <p class="section-title">{{ tab === 'open' ? 'Nothing is on your plate.' : 'Nothing finished yet.' }}</p>
          <p class="mt-1.5 max-w-xl text-base text-muted">
            {{ tab === 'done' ? 'Tasks you finish show up here.' : unclaimed.length ? 'Take one of the tasks below, or add your own.' : 'Tasks assigned to you show up here, soonest due first.' }}
          </p>
        </div>

        <p v-else-if="!visible.length && filtered" class="text-base text-muted">No tasks match.</p>

        <!-- Open, by due date; or done, newest first -->
        <div v-else class="task-list space-y-5">
          <section v-for="g in tab === 'open' ? groups : [{ key: 'done', tasks: visible }]" :key="g.key" :aria-label="g.label ?? 'Done'" class="card">
            <h2 v-if="g.label" class="section-title mb-1.5">{{ g.label }}</h2>
            <ul>
              <TaskRow
                v-for="t in g.tasks" :key="t.id" :task="t" :today="today" hide-who :current="openedTask?.id === t.id" :saving="saving.has(t.id)"
                @open="openTask(t)" @change="change(t, $event)" @delete="deleteTask(t)"
              />
            </ul>
          </section>
        </div>

        <StageLegend v-if="!calendarView && tab === 'open' && visible.length" class="mt-10" />

        <p v-if="!calendarView && tab === 'done' && !filtered && current.data.value.length >= 100" class="mt-6 text-sm text-muted">Showing your 100 most recently completed tasks.</p>

        <!-- Tasks without anyone, while there's room on your list -->
        <section v-if="unclaimed.length" class="card mt-5" aria-labelledby="unclaimed-heading">
          <h2 id="unclaimed-heading" tabindex="-1" class="section-title mb-1.5 outline-none">Nobody has these yet</h2>
          <ul>
            <li v-for="t in unclaimed.slice(0, 5)" :key="t.id" :data-task-id="t.id" class="flex items-center justify-between gap-4 border-b border-border py-2 last:border-b-0">
              <button type="button" class="task-open !min-h-0 !py-1" @click="openTask(t)">
                <span class="task-title">{{ t.title }}</span>
                <span class="mt-0.5 block text-sm text-muted">{{ t.project.name }}, {{ duePhrase(t, today) }}</span>
              </button>
              <button type="button" class="btn-secondary shrink-0" :disabled="saving.has(t.id)" :aria-label="`I'll take ${t.title}`" @click="take(t)">{{ saving.has(t.id) ? 'Taking…' : "I'll take it" }}</button>
            </li>
          </ul>
          <p v-if="unclaimed.length > 5" class="pt-3 text-sm text-muted">And {{ unclaimed.length - 5 }} more <NuxtLink to="/dashboard?who=none" class="underline underline-offset-4">on Home</NuxtLink>.</p>
        </section>
        </div>
      </div>
    </div>

    <TaskPanel :task="openedTask" :today="today" @close="close()" @changed="reload" @finish="finishOpened" @delete="deleteTask(openedTask)" />

    <UndoNotice :pending="pendingDelete" :finished="finished" :error="error || undoError" @undo-finish="undoFinish" @undo-delete="undo" @dismiss="error = undoError = ''" />
    <TaskFormModal :open="dialog.open" :default-due-date="dialog.dueDate" assign-to-me @close="dialog.open = false" @saved="onAdded" />
  </div>
</template>
