<script setup>
definePageMeta({ middleware: 'auth' })

const route = useRoute()
const apiBase = useRuntimeConfig().public.apiBase
const headers = useApiHeaders()
const { request } = useApi()

const { data: project, error, refresh } = useFetch(() => `/projects/${route.params.id}`, { baseURL: apiBase, headers })
// deep: tasks change in place while you drag them
const { data: tasks, pending: tasksPending, refresh: refreshTasks } = useFetch(() => `/projects/${route.params.id}/tasks`, { baseURL: apiBase, headers, default: () => [], deep: true })

useHead(() => ({ title: project.value ? `${project.value.name} – Tasklane` : 'Project – Tasklane' }))

const status = computed(() => project.value && projectStatus(project.value.status))
const overdue = computed(() => project.value && isOverdue(project.value))
const columns = computed(() => TASK_COLUMNS.map(col => ({
  ...col,
  tasks: tasks.value.filter(t => t.status === col.value && !isHidden(t.id) && matches(t)),
})))

// Labels and filters. The filters live in the address (?q=&assignee=&priority=&label=),
// so a filtered board survives a reload and can be shared.
const { data: labels, refresh: refreshLabels } = useFetch(() => `/projects/${route.params.id}/labels`, { baseURL: apiBase, headers, default: () => [] })
const showLabels = ref(false)
const filters = computed(() => ({
  q: String(route.query.q ?? '').trim().toLowerCase(),
  assignee: String(route.query.assignee ?? ''),
  priority: String(route.query.priority ?? ''),
  label: String(route.query.label ?? ''),
}))
const filtering = computed(() => Object.values(filters.value).some(Boolean))
function setFilter(key, value) {
  navigateTo({ query: { ...route.query, [key]: value || undefined } }, { replace: true })
}
function clearFilters() {
  search.value = ''
  navigateTo({ query: { ...route.query, q: undefined, assignee: undefined, priority: undefined, label: undefined } }, { replace: true })
}
// The text box updates the address a moment after typing stops
const search = ref(String(route.query.q ?? ''))
let searchTimer
watch(search, (value) => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => setFilter('q', value.trim()), 250)
})
watch(() => route.query.q, (q) => { if ((q ?? '') !== search.value.trim()) search.value = String(q ?? '') })

function matches(task) {
  const f = filters.value
  if (f.q && !`${task.code} ${task.title}`.toLowerCase().includes(f.q)) return false
  if (f.assignee === 'me' && task.assignee?.id !== user.value?.id) return false
  if (f.assignee === 'none' && task.assignee) return false
  if (/^\d+$/.test(f.assignee) && task.assignee?.id !== Number(f.assignee)) return false
  if (f.priority && task.priority !== f.priority) return false
  if (f.label && !task.labels?.some(l => l.id === Number(f.label))) return false
  return true
}
const totalShown = computed(() => columns.value.reduce((n, c) => n + c.tasks.length, 0))
const totalTasks = computed(() => tasks.value.filter(t => !isHidden(t.id)).length)

// Board or calendar, and the calendar's month, also kept in the address (?view=calendar&month=2027-03)
const calendarView = computed(() => route.query.view === 'calendar')
const month = computed(() => calendarMonth(route.query.month))
function setView(view) {
  navigateTo({ query: { ...route.query, view: view === 'calendar' ? 'calendar' : undefined, month: undefined } }, { replace: true })
}
function setMonth(value) {
  navigateTo({ query: { ...route.query, month: value === calendarMonth() ? undefined : value } }, { replace: true })
}
const shownTasks = computed(() => tasks.value.filter(t => !isHidden(t.id) && matches(t)))
const undatedShown = computed(() => shownTasks.value.filter(t => !t.due_on).length)

// Dragging a task to another day changes its due date
async function moveDue(task, day) {
  const before = { due_on: task.due_on, due_date: task.due_date }
  task.due_on = day // show it straight away
  savingIds.value = new Set(savingIds.value).add(task.id)
  boardError.value = ''
  try {
    Object.assign(task, await request(`/tasks/${task.id}`, { method: 'PATCH', body: { due_date: day } }))
    activityFeed.value?.refresh()
  } catch {
    Object.assign(task, before)
    boardError.value = `Couldn't change the due date of ${task.code}. Please try again.`
  } finally {
    const next = new Set(savingIds.value)
    next.delete(task.id)
    savingIds.value = next
  }
}

// Task dialog: new (optionally in a column or on a day) or open an existing task
const taskDialog = reactive({ open: false, task: null, status: 'todo', dueDate: '' })
function newTask(status = 'todo', dueDate = '') {
  Object.assign(taskDialog, { open: true, task: null, status, dueDate })
}
function openTask(task) {
  Object.assign(taskDialog, { open: true, task, status: task.status, dueDate: '' })
}
function openTaskById(id) {
  const task = tasks.value.find(t => t.id === Number(id))
  if (task) openTask(task)
}
async function onTaskChanged() {
  taskDialog.open = false
  await Promise.all([refreshTasks(), refresh(), refreshLabels(), activityFeed.value?.refresh()]) // the board, progress/counts, labels and activity
}

// Quick actions from a card's ⋯ menu
const { user } = useAuth()
const savingIds = ref(new Set())
async function changeTask(task, fields) {
  const before = { status: task.status, priority: task.priority, assignee: task.assignee }
  // Show it straight away
  Object.assign(task, fields)
  if ('assignee_id' in fields) task.assignee = fields.assignee_id ? { id: user.value.id, name: user.value.name } : null
  savingIds.value = new Set(savingIds.value).add(task.id)
  boardError.value = ''
  try {
    Object.assign(task, await request(`/tasks/${task.id}`, { method: 'PATCH', body: fields }))
    if ('status' in fields) await refreshTasks() // it went to the bottom of its new column
    refresh() // progress and counts
    activityFeed.value?.refresh()
  } catch {
    Object.assign(task, before)
    boardError.value = `Couldn't update ${task.code}. Please try again.`
  } finally {
    const next = new Set(savingIds.value)
    next.delete(task.id)
    savingIds.value = next
  }
  // A moved card is redrawn in its new column, which drops keyboard focus:
  // put it back on the card's menu button once that is enabled again
  if ('status' in fields && document.activeElement === document.body) {
    await nextTick()
    document.querySelector(`[data-task-id="${task.id}"] [aria-haspopup="menu"]`)?.focus()
  }
}

// Deleting from the menu can be undone for a few seconds
const { pending: pendingDelete, error: undoError, isHidden, remove, undo } = useUndoableDelete()
function deleteTask(task) {
  remove(task, {
    onDeleted: () => {
      refreshTasks()
      refresh()
      activityFeed.value?.refresh()
    },
  })
}

// Activity, refreshed after each change made here
const activityFeed = ref(null)

// Links from the dashboard's activity open a task: /projects/1?task=12
watch([tasks, () => route.query.task], ([list, id]) => {
  if (!import.meta.client || !id || !list.length) return
  openTaskById(id)
  navigateTo({ query: { ...route.query, task: undefined } }, { replace: true })
}, { immediate: true })

// Drag and drop between and within columns (mouse; on touch screens,
// open the task and change its status instead)
const dragging = ref(null)    // the task being dragged
const dropTarget = ref(null)  // { status, index } among the column's other tasks
const boardError = ref('')

function onDragStart(event, task) {
  // Moving between hidden cards would land it in surprising places
  if (filtering.value) return event.preventDefault()
  dragging.value = task
  event.dataTransfer.effectAllowed = 'move'
  event.dataTransfer.setData('text/plain', task.code)
}
function onDragEnd() {
  dragging.value = null
  dropTarget.value = null
}
function onDragOver(event, status) {
  if (!dragging.value) return
  event.preventDefault()
  event.dataTransfer.dropEffect = 'move'
  const cards = [...event.currentTarget.querySelectorAll('[data-task-id]')]
    .filter(el => Number(el.dataset.taskId) !== dragging.value.id)
  let index = cards.findIndex(el => {
    const r = el.getBoundingClientRect()
    return event.clientY < r.top + r.height / 2
  })
  if (index === -1) index = cards.length
  if (dropTarget.value?.status !== status || dropTarget.value?.index !== index) {
    dropTarget.value = { status, index }
  }
}
// Position of a task among its column's other tasks (for the drop marker)
function othersIndex(col, task) {
  return col.tasks.filter(t => t.id !== dragging.value?.id).indexOf(task)
}
function showMarkerBefore(col, task) {
  return dropTarget.value?.status === col.value && task.id !== dragging.value?.id && othersIndex(col, task) === dropTarget.value.index
}
function showMarkerAtEnd(col) {
  return dropTarget.value?.status === col.value
    && dropTarget.value.index === col.tasks.filter(t => t.id !== dragging.value?.id).length
}

async function onDrop() {
  const task = dragging.value
  const target = dropTarget.value
  onDragEnd()
  if (!task || !target) return

  const others = tasks.value.filter(t => t.status === target.status && t.id !== task.id && !isHidden(t.id))
  const currentIndex = tasks.value.filter(t => t.status === task.status && !isHidden(t.id)).indexOf(task)
  if (task.status === target.status && currentIndex === target.index) return // dropped where it was

  // Show the move straight away: take the task out, then put it before the
  // task now at that spot (or after the column's last task)
  const list = tasks.value.filter(t => t.id !== task.id)
  const before = others[target.index]
  let at = before ? list.indexOf(before) : (others.length ? list.indexOf(others[others.length - 1]) + 1 : list.length)
  task.status = target.status
  list.splice(at, 0, task)
  tasks.value = list
  boardError.value = ''

  try {
    Object.assign(task, await request(`/tasks/${task.id}/move`, { method: 'POST', body: { status: target.status, position: target.index } }))
    refresh() // progress and done counts
    activityFeed.value?.refresh()
  } catch {
    boardError.value = `Couldn't move ${task.code}. The board has been reloaded.`
    refreshTasks()
  }
}

// Members
const showMembers = ref(false)
function onMembersChanged(updated) {
  project.value = updated
  refreshTasks() // removed people's tasks are now unassigned
  activityFeed.value?.refresh()
}
async function onLeft() {
  showMembers.value = false
  await navigateTo('/projects')
}

// Edit
const showEdit = ref(false)
function onSaved(updated) {
  project.value = updated
  showEdit.value = false
  activityFeed.value?.refresh()
}

// Delete
const showDelete = ref(false)
const deleting = ref(false)
const deleteError = ref('')
async function confirmDelete() {
  deleting.value = true
  deleteError.value = ''
  try {
    await request(`/projects/${project.value.id}`, { method: 'DELETE' })
    showDelete.value = false
    await navigateTo('/projects')
  } catch (e) {
    deleteError.value = e?.data?.message || 'Could not delete the project.'
  } finally {
    deleting.value = false
  }
}
</script>

<template>
  <div class="p-6 lg:px-10 space-y-6">
    <NuxtLink to="/projects" class="inline-flex items-center gap-1 text-sm text-muted hover:text-fg transition-colors">
      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
      Projects
    </NuxtLink>

    <!-- Not found / not allowed / failed -->
    <div v-if="error" class="flex flex-col items-center gap-3 rounded-xl border border-border bg-surface p-12 text-center">
      <span class="material-symbols-outlined text-4xl text-muted" aria-hidden="true">{{ [403, 404].includes(error.statusCode) ? 'folder_off' : 'cloud_off' }}</span>
      <p class="text-lg font-semibold text-fg">
        {{ [403, 404].includes(error.statusCode) ? "This project doesn't exist or you're not a member." : "Couldn't load this project." }}
      </p>
      <div class="flex gap-3">
        <button v-if="![403, 404].includes(error.statusCode)" class="btn-secondary" @click="refresh()">Try again</button>
        <NuxtLink to="/projects" class="btn-secondary">Back to projects</NuxtLink>
      </div>
    </div>

    <div v-else-if="!project" class="space-y-4">
      <div class="h-10 w-72 animate-pulse rounded-lg bg-surface"></div>
      <div class="h-28 animate-pulse rounded-xl bg-surface"></div>
    </div>

    <template v-else>
      <!-- Header -->
      <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
        <div class="flex items-start gap-4 min-w-0">
          <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-accent/10 font-mono text-sm font-bold text-accent-fg">{{ project.key }}</span>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
              <h1 class="text-2xl sm:text-3xl font-bold text-fg tracking-tight break-words">{{ project.name }}</h1>
              <span :class="['rounded-md border px-2 py-0.5 text-xs font-semibold', TONE_CLASSES[status.tone].soft]">{{ status.label }}</span>
            </div>
            <p class="mt-1 text-muted whitespace-pre-line">{{ project.description || 'No description.' }}</p>
          </div>
        </div>
        <div v-if="project.can.update || project.can.delete" class="flex shrink-0 gap-2">
          <button v-if="project.can.update" class="btn-secondary" @click="showEdit = true">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">edit</span>
            Edit
          </button>
          <button v-if="project.can.delete" class="btn-secondary !text-danger hover:!bg-danger/10" @click="showDelete = true">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
            Delete
          </button>
        </div>
      </div>

      <!-- Facts -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-border bg-surface p-4">
          <p class="text-xs text-muted">Progress</p>
          <p class="mt-1 text-2xl font-bold text-fg">{{ project.progress }}%</p>
          <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-surface-2">
            <div class="h-full rounded-full bg-accent" :style="{ width: project.progress + '%' }"></div>
          </div>
        </div>
        <div class="rounded-xl border border-border bg-surface p-4">
          <p class="text-xs text-muted">Tasks</p>
          <p class="mt-1 text-2xl font-bold text-fg">{{ project.tasks_total }}</p>
          <p class="text-xs text-muted">{{ project.tasks_done }} done</p>
        </div>
        <div class="rounded-xl border border-border bg-surface p-4">
          <p class="text-xs text-muted">Due date</p>
          <p :class="['mt-1 text-lg font-bold', overdue ? 'text-danger' : 'text-fg']">{{ formatDate(project.due_date) ?? '—' }}</p>
          <p class="text-xs text-muted">{{ overdue ? 'Overdue' : project.start_date ? `Started ${formatDate(project.start_date)}` : 'No start date' }}</p>
        </div>
        <div class="rounded-xl border border-border bg-surface p-4">
          <div class="flex items-center justify-between gap-2">
            <p class="text-xs text-muted">Members · {{ project.members.length }}</p>
            <button type="button" class="text-xs font-semibold text-accent-fg hover:underline" @click="showMembers = true">
              {{ project.can.update ? 'Manage' : 'View' }}
            </button>
          </div>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <span
              v-for="m in project.members"
              :key="m.id"
              :title="`${m.name}${m.role === 'owner' ? ' (owner)' : ''}`"
              :class="['flex size-8 items-center justify-center rounded-full text-[11px] font-semibold', m.role === 'owner' ? 'bg-accent text-white' : 'bg-surface-2 text-fg']"
            >{{ initials(m.name) }}</span>
          </div>
        </div>
      </div>

      <!-- Tasks by column -->
      <section aria-labelledby="tasks-heading" class="space-y-3">
        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <h2 id="tasks-heading" class="text-lg font-bold text-fg">Tasks</h2>
            <div class="flex rounded-lg border border-border bg-surface p-0.5" role="group" aria-label="View">
              <button
                v-for="v in [{ value: 'board', label: 'Board', icon: 'view_kanban' }, { value: 'calendar', label: 'Calendar', icon: 'calendar_month' }]"
                :key="v.value" type="button"
                :aria-pressed="(v.value === 'calendar') === calendarView"
                :class="[
                  'flex items-center gap-1.5 rounded-md px-2.5 py-1 text-sm font-medium transition-colors',
                  (v.value === 'calendar') === calendarView ? 'bg-accent/10 text-accent-fg' : 'text-muted hover:text-fg',
                ]"
                @click="setView(v.value)"
              >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ v.icon }}</span>
                <span class="hidden sm:inline">{{ v.label }}</span><span class="sr-only sm:hidden">{{ v.label }}</span>
              </button>
            </div>
          </div>
          <button class="btn-primary !py-2" @click="newTask()">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
            New task
          </button>
        </div>
        <!-- Filters -->
        <div class="flex flex-wrap items-center gap-2">
          <label class="relative w-full sm:w-60">
            <span class="sr-only">Filter tasks by title or code</span>
            <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-muted" aria-hidden="true">filter_list</span>
            <input v-model="search" type="search" class="field-input !py-2 !pl-9 text-sm" placeholder="Filter by title or code" />
          </label>
          <select aria-label="Filter by assignee" :value="filters.assignee" class="field-input !w-auto !py-2 !pr-9 text-sm" @change="setFilter('assignee', $event.target.value)">
            <option value="">Anyone</option>
            <option value="me">Assigned to me</option>
            <option value="none">Unassigned</option>
            <option v-for="m in project.members" :key="m.id" :value="String(m.id)">{{ m.name }}</option>
          </select>
          <select aria-label="Filter by priority" :value="filters.priority" class="field-input !w-auto !py-2 !pr-9 text-sm" @change="setFilter('priority', $event.target.value)">
            <option value="">Any priority</option>
            <option value="urgent">Urgent</option>
            <option value="high">High</option>
            <option value="medium">Medium</option>
            <option value="low">Low</option>
          </select>
          <select v-if="labels.length || filters.label" aria-label="Filter by label" :value="filters.label" class="field-input !w-auto !py-2 !pr-9 text-sm" @change="setFilter('label', $event.target.value)">
            <option value="">Any label</option>
            <option v-for="l in labels" :key="l.id" :value="String(l.id)">{{ l.name }}</option>
          </select>
          <button type="button" class="btn-secondary !px-3 !py-2 text-sm" @click="showLabels = true">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">label</span>
            Labels
          </button>
          <button v-if="filtering" type="button" class="px-2 py-2 text-sm font-medium text-accent-fg hover:underline" @click="clearFilters">Clear filters</button>
        </div>
        <p v-if="filtering" class="text-xs text-muted" aria-live="polite">
          Showing {{ totalShown }} of {{ totalTasks }} {{ totalTasks === 1 ? 'task' : 'tasks' }}.<span v-if="!calendarView" class="hidden md:inline"> Dragging is paused while filters are on.</span>
        </p>
        <p v-else-if="calendarView" class="hidden md:block text-xs text-muted">Drag a task to another day to change its due date. Use a day's + to add a task due then.</p>
        <p v-else class="hidden md:block text-xs text-muted">Drag cards to move them. Click a card to open it.</p>
        <p v-if="boardError" role="alert" class="rounded-lg border border-danger/30 bg-danger/10 px-4 py-2.5 text-sm text-danger">{{ boardError }}</p>
        <TaskCalendar
          v-if="calendarView"
          :tasks="shownTasks"
          :month="month"
          :saving-ids="savingIds"
          :loading="tasksPending"
          :undated="undatedShown"
          @update:month="setMonth"
          @open="openTask"
          @create="newTask('todo', $event)"
          @move="moveDue"
        />
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
          <div
            v-for="col in columns"
            :key="col.value"
            :class="[
              'flex flex-col gap-3 rounded-xl border p-3 transition-colors',
              dropTarget?.status === col.value ? 'border-accent/50 bg-accent/5' : 'border-border bg-surface/50',
            ]"
            @dragover="onDragOver($event, col.value)"
            @drop.prevent="onDrop"
          >
            <div class="flex items-center justify-between px-1">
              <span class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-muted">
                <span :class="['size-2 rounded-full', TONE_CLASSES[col.tone].dot]"></span>
                {{ col.label }}
                <span class="rounded-full bg-surface-2 px-2 font-normal normal-case tracking-normal">{{ col.tasks.length }}</span>
              </span>
              <button
                type="button"
                class="flex size-7 items-center justify-center rounded-md text-muted hover:bg-surface-2 hover:text-fg transition-colors"
                :aria-label="`New task in ${col.label}`"
                @click="newTask(col.value)"
              >
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
              </button>
            </div>
            <div v-if="tasksPending && !tasks.length" class="h-20 animate-pulse rounded-lg bg-surface"></div>
            <p v-else-if="!col.tasks.length && dropTarget?.status !== col.value" class="rounded-lg border border-dashed border-border py-6 text-center text-xs text-muted">{{ filtering ? 'No matching tasks' : 'No tasks' }}</p>
            <template v-for="task in col.tasks" :key="task.id">
            <div v-if="showMarkerBefore(col, task)" class="h-1 rounded-full bg-accent" aria-hidden="true"></div>
            <!-- The title is the card's button; clicking anywhere else on it opens it too -->
            <article
              :data-task-id="task.id"
              :draggable="!filtering"
              :class="[
                'flex cursor-pointer flex-col gap-2 rounded-lg border border-border bg-surface p-3 transition hover:border-accent/40 focus-within:border-accent/60',
                dragging?.id === task.id && 'opacity-40',
                savingIds.has(task.id) && 'opacity-60',
              ]"
              @click="openTask(task)"
              @dragstart="onDragStart($event, task)"
              @dragend="onDragEnd"
            >
              <div class="flex items-center justify-between gap-2">
                <span class="font-mono text-[11px] font-semibold text-accent-fg">{{ task.code }}</span>
                <span class="flex items-center gap-1">
                  <span :class="['rounded border px-1.5 text-[11px] font-semibold capitalize', TONE_CLASSES[PRIORITY_TONES[task.priority] ?? 'muted'].soft]">{{ task.priority }}</span>
                  <TaskActionsMenu
                    :task="task"
                    :disabled="savingIds.has(task.id)"
                    class="-my-1 -mr-1.5"
                    @open="openTask(task)"
                    @change="changeTask(task, $event)"
                    @delete="deleteTask(task)"
                  />
                </span>
              </div>
              <p class="text-sm font-medium leading-snug text-fg">
                <template v-if="task.type === 'bug'"><span class="material-symbols-outlined align-[-3px] mr-1 text-[16px] text-danger" title="Bug" aria-hidden="true">bug_report</span><span class="sr-only">Bug: </span></template>
                <button type="button" class="text-left hover:text-accent-fg focus-visible:outline-none focus-visible:underline" @click.stop="openTask(task)"><span class="sr-only">{{ task.code }}: </span>{{ task.title }}</button>
              </p>
              <ul v-if="task.labels?.length" class="flex flex-wrap gap-1" aria-label="Labels">
                <li v-for="l in task.labels.slice(0, 3)" :key="l.id" :class="['rounded-full px-2 py-0.5 text-[11px] font-semibold', labelColor(l.color).chip]">{{ l.name }}</li>
                <li v-if="task.labels.length > 3" class="rounded-full bg-surface-2 px-2 py-0.5 text-[11px] text-muted" :title="task.labels.slice(3).map(l => l.name).join(', ')">+{{ task.labels.length - 3 }}<span class="sr-only"> more: {{ task.labels.slice(3).map(l => l.name).join(', ') }}</span></li>
              </ul>
              <div class="flex items-center justify-between gap-2 text-xs text-muted">
                <span class="flex items-center gap-1.5 min-w-0">
                  <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-surface-2 text-[10px] font-semibold text-fg">{{ initials(task.assignee?.name) }}</span>
                  <span class="truncate">{{ task.assignee?.name ?? 'Unassigned' }}</span>
                </span>
                <span class="flex shrink-0 items-center gap-2.5">
                  <span
                    v-if="task.checklist_total"
                    :class="['flex items-center gap-0.5 tabular-nums', task.checklist_done === task.checklist_total && 'font-semibold text-success']"
                    :title="`Checklist: ${task.checklist_done} of ${task.checklist_total} done`"
                  >
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">{{ task.checklist_done === task.checklist_total ? 'check_box' : 'checklist' }}</span>{{ task.checklist_done }}/{{ task.checklist_total }}<span class="sr-only"> checklist steps done</span>
                  </span>
                  <span v-if="task.comments_count" class="flex items-center gap-0.5" :title="`${task.comments_count} ${task.comments_count === 1 ? 'comment' : 'comments'}`">
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">chat_bubble</span>{{ task.comments_count }}<span class="sr-only"> {{ task.comments_count === 1 ? 'comment' : 'comments' }}</span>
                  </span>
                  <span v-if="task.attachments_count" class="flex items-center gap-0.5" :title="`${task.attachments_count} ${task.attachments_count === 1 ? 'file' : 'files'}`">
                    <span class="material-symbols-outlined text-[15px]" aria-hidden="true">attach_file</span>{{ task.attachments_count }}<span class="sr-only"> {{ task.attachments_count === 1 ? 'file' : 'files' }}</span>
                  </span>
                  <span v-if="task.due_date" class="font-mono">{{ task.due_date }}</span>
                </span>
              </div>
            </article>
            </template>
            <div v-if="showMarkerAtEnd(col)" class="h-1 rounded-full bg-accent" aria-hidden="true"></div>
          </div>
        </div>
      </section>

      <section aria-labelledby="activity-heading" class="space-y-3">
        <h2 id="activity-heading" class="text-lg font-bold text-fg">Activity</h2>
        <ProjectActivity ref="activityFeed" :project-id="project.id" @open-task="openTaskById" />
      </section>

      <UndoNotice :pending="pendingDelete" :error="undoError" @undo="undo" @dismiss="undoError = ''" />

      <ProjectFormModal :open="showEdit" :project="project" @close="showEdit = false" @saved="onSaved" />

      <ProjectMembersModal
        :open="showMembers"
        :project="project"
        @close="showMembers = false"
        @changed="onMembersChanged"
        @left="onLeft"
      />

      <ProjectLabelsModal
        :open="showLabels"
        :project-id="project.id"
        :can-delete="!!project.can?.delete"
        @close="showLabels = false"
        @changed="refreshLabels(); refreshTasks(); activityFeed?.refresh()"
      />

      <TaskFormModal
        :open="taskDialog.open"
        :task="taskDialog.task"
        :project="project"
        :default-status="taskDialog.status"
        :default-due-date="taskDialog.dueDate"
        @close="taskDialog.open = false"
        @saved="onTaskChanged"
        @deleted="onTaskChanged"
      />

      <AppModal :open="showDelete" title="Delete project?" :persistent="deleting" @close="showDelete = false">
        <p class="text-sm text-muted">
          <span class="font-semibold text-fg">{{ project.name }}</span> and its {{ project.tasks_total }}
          {{ project.tasks_total === 1 ? 'task' : 'tasks' }} will be deleted for everyone. This can't be undone.
        </p>
        <p v-if="deleteError" class="mt-3 text-sm text-danger">{{ deleteError }}</p>
        <div class="mt-6 flex justify-end gap-3">
          <button class="btn-secondary" :disabled="deleting" @click="showDelete = false">Cancel</button>
          <button class="btn-primary !py-2.5 !bg-danger hover:!bg-danger/90 !shadow-danger/25" :disabled="deleting" @click="confirmDelete">
            {{ deleting ? 'Deleting…' : 'Delete project' }}
          </button>
        </div>
      </AppModal>
    </template>
  </div>
</template>
