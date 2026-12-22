<script setup>
definePageMeta({ middleware: 'auth' })
useHead({ title: 'My Tasks – Tasklane' })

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
watch(tab, (value) => {
  router.replace({ query: { ...route.query, tab: value === 'done' ? 'done' : undefined } })
})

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
function setView(view) {
  router.replace({ query: { ...route.query, view: view === 'calendar' ? 'calendar' : undefined, month: undefined } })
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
const search = ref('')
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
  search.value = ''
}
function matches(t) {
  const q = search.value.trim().toLowerCase()
  return !isHidden(t.id)
    && (!projectId.value || t.project.id === Number(projectId.value))
    && (!labelId.value || t.labels?.some(l => l.id === Number(labelId.value)))
    && (!q || t.title.toLowerCase().includes(q) || t.code.toLowerCase().includes(q))
}
const visible = computed(() => current.value.data.value.filter(matches))
const calendarTasks = computed(() => calendar.tasks.filter(matches))
const undatedOpen = computed(() => open.data.value.filter(t => !t.due_on && matches(t)).length)

// Dragging a task to another day changes its due date
async function moveDue(task, day) {
  const before = { due_on: task.due_on, due_date: task.due_date }
  task.due_on = day // show it straight away
  saving.value = new Set(saving.value).add(task.id)
  error.value = ''
  try {
    Object.assign(task, await request(`/tasks/${task.id}`, { method: 'PATCH', body: { due_date: day } }))
    refreshCounts() // it may no longer be overdue, or now be
    open.refresh()
  } catch (e) {
    Object.assign(task, before)
    error.value = e?.statusCode === 403
      ? `You're no longer a member of ${task.project.name}, so ${task.code} can't be changed.`
      : `Couldn't change the due date of ${task.code}. Please try again.`
  } finally {
    const next = new Set(saving.value)
    next.delete(task.id)
    saving.value = next
  }
}
const filtered = computed(() => !!projectId.value || !!labelId.value || !!search.value.trim())

// Open tasks grouped by when they're due. A task you just ticked off stays
// in its group, struck through, until the list reloads, so a mis-click is
// easy to undo.
const groups = computed(() => DUE_GROUPS
  .map(g => ({ ...g, tasks: visible.value.filter(t => dueGroup(t.due_on) === g.key) }))
  .filter(g => g.tasks.length))

// With little on your list, offer open tasks that nobody has yet
const { data: timeline, refresh: refreshTimeline } = useFetch('/timeline', { baseURL: apiBase, headers, immediate: false })
const openLoaded = useLoadedOnce(open.pending)
const roomForMore = computed(() => tab.value === 'open' && !calendarView.value && !filtered.value
  && openLoaded.value && !open.error.value && open.data.value.length < 3)
watch([roomForMore, open.data], ([yes]) => { if (yes) refreshTimeline() })
onMounted(() => { if (roomForMore.value) refreshTimeline() })
const unclaimed = computed(() => (roomForMore.value ? timeline.value?.tasks ?? [] : []).filter(t => !t.assignee && !taken.value.has(t.id)))
const taken = ref(new Set()) // gone from the list at once, before it reloads
async function take(task) {
  saving.value = new Set(saving.value).add(task.id)
  error.value = ''
  try {
    await request(`/tasks/${task.id}`, { method: 'PATCH', body: { assignee_id: user.value.id } })
    taken.value = new Set(taken.value).add(task.id)
    // Its button is gone: keep keyboard focus nearby
    await nextTick()
    document.getElementById('unclaimed-heading')?.focus()
    await Promise.all([open.refresh(), refreshCounts()])
    await refreshTimeline()
    taken.value = new Set([...taken.value].filter(id => id !== task.id))
  } catch {
    error.value = `Couldn't give you ${task.code}. Please try again.`
  } finally {
    const next = new Set(saving.value)
    next.delete(task.id)
    saving.value = next
  }
}

// Changing a task
const saving = ref(new Set())
const error = ref('')
async function setStatus(task, status) {
  if (task.status === status) return
  const previous = { status: task.status, completed_at: task.completed_at }
  task.status = status // show it straight away
  saving.value = new Set(saving.value).add(task.id)
  error.value = ''
  try {
    Object.assign(task, await request(`/tasks/${task.id}`, { method: 'PATCH', body: { status } }))
    refreshCounts()
  } catch (e) {
    Object.assign(task, previous)
    error.value = e?.statusCode === 403
      ? `You're no longer a member of ${task.project.name}, so ${task.code} can't be changed.`
      : `Couldn't update ${task.code}. Please try again.`
  } finally {
    const next = new Set(saving.value)
    next.delete(task.id)
    saving.value = next
  }
}

// Quick actions from a row's ⋯ menu. Unassigning yourself takes the task
// off this list, so the list reloads.
async function changeTask(task, fields) {
  if ('status' in fields) return setStatus(task, fields.status)
  const before = { priority: task.priority }
  if ('priority' in fields) task.priority = fields.priority
  saving.value = new Set(saving.value).add(task.id)
  error.value = ''
  try {
    Object.assign(task, await request(`/tasks/${task.id}`, { method: 'PATCH', body: fields }))
    if ('assignee_id' in fields) await Promise.all([current.value.refresh(), refreshCounts()])
  } catch {
    Object.assign(task, before)
    error.value = `Couldn't update ${task.code}. Please try again.`
  } finally {
    const next = new Set(saving.value)
    next.delete(task.id)
    saving.value = next
  }
}

// Deleting from the menu can be undone for a few seconds
const { pending: pendingDelete, error: undoError, isHidden, remove, undo } = useUndoableDelete()
function deleteTask(task) {
  remove(task, { onDeleted: () => { current.value.refresh(); refreshCounts(); if (calendarView.value) loadCalendar() } })
}

// Task dialog: open a task, or add one assigned to you, due on a day if given
const taskDialog = reactive({ open: false, task: null, dueDate: '' })
function openTask(task) {
  Object.assign(taskDialog, { open: true, task, dueDate: '' })
}
function newTaskOn(day = '') {
  Object.assign(taskDialog, { open: true, task: null, dueDate: day })
}
async function onTaskChanged() {
  taskDialog.open = false
  await Promise.all([current.value.refresh(), refreshCounts(), calendarView.value && loadCalendar(), timeline.value && refreshTimeline()])
}

const tabs = computed(() => [
  { value: 'open', label: 'Open', count: counts.value?.open },
  { value: 'done', label: 'Done', count: counts.value?.done },
])
</script>

<template>
  <div class="page space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <h1 class="page-title">My Tasks</h1>
        <p class="text-muted mt-1">
          Assigned to you across your projects.
          <span v-if="counts?.overdue" class="text-danger font-medium">{{ counts.overdue }} late.</span>
        </p>
      </div>
      <div class="segmented self-start sm:self-auto" role="group" aria-label="View">
        <button type="button" :aria-pressed="!calendarView" @click="setView('list')">List</button>
        <button type="button" :aria-pressed="calendarView" @click="setView('calendar')">Calendar</button>
      </div>
    </div>

    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
      <p v-if="calendarView" class="hidden md:block text-xs text-muted">Open and done tasks by due date. Drag a task to another day to change it, or use a day's + to add one.</p>
      <div v-else class="flex gap-1" role="tablist" aria-label="Open or done tasks">
        <button
          v-for="t in tabs"
          :key="t.value"
          role="tab"
          :aria-selected="tab === t.value"
          :class="[
            'flex min-h-11 items-center gap-2 rounded-full px-4 text-sm font-semibold transition-colors',
            tab === t.value ? 'bg-accent text-bg' : 'text-fg hover:bg-surface-2',
          ]"
          @click="tab = t.value"
        >
          {{ t.label }}
          <span v-if="t.count != null" class="text-xs font-normal tabular-nums">{{ t.count }}</span>
        </button>
      </div>
      <div v-if="calendarView || filtered || current.data.value.length" class="flex flex-col sm:flex-row sm:flex-wrap gap-3">
        <label class="sm:w-48">
          <span class="sr-only">Project</span>
          <select v-model="projectId" class="field-input !py-2">
            <option value="">All projects</option>
            <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
          </select>
        </label>
        <label v-if="labelGroups.length || labelId" class="sm:w-48">
          <span class="sr-only">Label</span>
          <select v-model="labelId" class="field-input !py-2">
            <option value="">Any label</option>
            <template v-if="labelGroups.length === 1">
              <option v-for="l in labelGroups[0].labels" :key="l.id" :value="l.id">{{ l.name }}</option>
            </template>
            <optgroup v-for="g in labelGroups" v-else :key="g.project.id" :label="g.project.name">
              <option v-for="l in g.labels" :key="l.id" :value="l.id">{{ l.name }}</option>
            </optgroup>
          </select>
        </label>
        <label class="relative block sm:w-64">
          <span class="sr-only">Search tasks</span>
          <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-muted" aria-hidden="true">search</span>
          <input v-model="search" type="search" placeholder="Search by title or ID" class="field-input !py-2 pl-10" />
        </label>
      </div>
    </div>

    <p v-if="error" role="alert" class="flex items-center justify-between gap-3 rounded-lg border border-danger/30 bg-danger/10 px-4 py-2.5 text-sm text-danger">
      {{ error }}
      <button class="material-symbols-outlined text-[18px]" aria-label="Dismiss" @click="error = ''">close</button>
    </p>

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
        @move="moveDue"
      />
    </template>

    <!-- Loading -->
    <div v-else-if="current.pending.value && !current.data.value.length" class="space-y-3">
      <div v-for="n in 4" :key="n" class="h-16 animate-pulse rounded-xl border border-border bg-surface"></div>
    </div>

    <!-- Failed -->
    <div v-else-if="current.error.value" class="flex flex-col items-center gap-3 rounded-xl border border-danger/30 bg-danger/5 p-10 text-center">
      <span class="material-symbols-outlined text-4xl text-danger" aria-hidden="true">cloud_off</span>
      <p class="text-fg font-medium">Couldn't load your tasks.</p>
      <button class="btn-secondary" @click="current.refresh()">Try again</button>
    </div>

    <!-- Nothing at all -->
    <div v-else-if="!current.data.value.length" class="-mx-4 bg-surface-2 px-4 py-10 sm:-mx-8 sm:px-8">
      <p class="section-title">{{ tab === 'open' ? 'Nothing is on your plate.' : 'Nothing finished yet.' }}</p>
      <p class="mt-2 max-w-xl text-base text-muted">
        {{ tab === 'done' ? 'Tasks you complete show up here.' : unclaimed.length ? 'Take one of the tasks below, or add your own.' : 'Tasks assigned to you show up here, soonest due first.' }}
      </p>
      <button v-if="tab === 'open'" type="button" class="btn-primary mt-5" @click="newTaskOn()">Add a task for yourself</button>
    </div>

    <!-- Filters hide everything -->
    <div v-else-if="!visible.length" class="rounded-xl border border-dashed border-border p-10 text-center text-sm text-muted">
      No tasks match.
      <button class="text-accent-fg hover:underline" @click="clearFilters">Clear filters</button>
    </div>

    <!-- Open: grouped by due date -->
    <div v-else-if="tab === 'open'" class="space-y-6">
      <section v-for="g in groups" :key="g.key" :aria-labelledby="`group-${g.key}`" class="space-y-0">
        <h2 :id="`group-${g.key}`" :class="['-mx-4 flex items-baseline gap-2 px-4 py-2 text-lg font-bold sm:-mx-8 sm:px-8', g.key === 'overdue' ? 'bg-fg text-bg' : 'text-fg']">
          {{ g.label }}
          <span class="text-sm font-normal tabular-nums">{{ g.tasks.length }}</span>
        </h2>
        <ul class="-mx-4 flex flex-col gap-[3px] sm:-mx-8">
          <MyTaskRow v-for="task in g.tasks" :key="task.id" :task="task" :saving="saving.has(task.id)" @status="setStatus(task, $event)" @open="openTask(task)" @change="changeTask(task, $event)" @delete="deleteTask(task)" />
        </ul>
      </section>
    </div>

    <!-- Done: newest first -->
    <ul v-else class="-mx-4 flex flex-col gap-[3px] sm:-mx-8">
      <MyTaskRow v-for="task in visible" :key="task.id" :task="task" :saving="saving.has(task.id)" @status="setStatus(task, $event)" @open="openTask(task)" @change="changeTask(task, $event)" @delete="deleteTask(task)" />
    </ul>

    <p v-if="!calendarView && tab === 'done' && !filtered && current.data.value.length >= 100" class="text-center text-xs text-muted">Showing your 100 most recently completed tasks.</p>

    <!-- Tasks without anyone, while there's room on your list -->
    <section v-if="unclaimed.length" aria-labelledby="unclaimed-heading">
      <h2 id="unclaimed-heading" tabindex="-1" class="outline-none flex items-baseline gap-2 py-2 text-lg font-bold text-fg">Nobody has these yet <span class="text-sm font-normal tabular-nums">{{ unclaimed.length }}</span></h2>
      <ul class="-mx-4 flex flex-col gap-[3px] sm:-mx-8">
        <li v-for="t in unclaimed.slice(0, 5)" :key="t.id" :class="['flex items-center justify-between gap-4 bg-lane-soft px-4 py-3 text-fg sm:px-8', laneClass(t.project.color)]">
          <button type="button" class="min-w-0 text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg" @click="openTask(t)">
            <span class="block break-words text-base font-semibold hover:underline">{{ t.title }}</span>
            <span class="mt-0.5 block text-sm">{{ t.project.name }}, {{ duePhrase(t, today) }}</span>
          </button>
          <button type="button" class="btn-secondary shrink-0" :disabled="saving.has(t.id)" :aria-label="`I'll take ${t.code}, ${t.title}`" @click="take(t)">{{ saving.has(t.id) ? 'Taking…' : "I'll take it" }}</button>
        </li>
      </ul>
      <p v-if="unclaimed.length > 5" class="pt-3 text-sm text-muted">And {{ unclaimed.length - 5 }} more in <NuxtLink to="/projects" class="underline underline-offset-4">your projects</NuxtLink>.</p>
    </section>

    <UndoNotice :pending="pendingDelete" :error="undoError" @undo="undo" @dismiss="undoError = ''" />

    <TaskFormModal
      :open="taskDialog.open"
      :task="taskDialog.task"
      :default-due-date="taskDialog.dueDate"
      :assign-to-me="!taskDialog.task"
      @close="taskDialog.open = false"
      @saved="onTaskChanged"
      @deleted="onTaskChanged"
    />
  </div>
</template>
