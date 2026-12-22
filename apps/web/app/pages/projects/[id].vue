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
const left = computed(() => project.value.tasks_total - project.value.tasks_done)
const people = computed(() => {
  const names = project.value.members.map(m => m.id === user.value?.id ? 'You' : m.name)
  return names.length > 4 ? `${names.slice(0, 3).join(', ')} and ${names.length - 3} more` : names.join(', ')
})

// The lanes. How they're sorted (?sort=priority|board) and whether they're
// compact (?density=compact) stay in the address, like the filters.
const SORTS = [
  { value: '',         label: 'Soonest due first' },
  { value: 'priority', label: 'Most urgent first' },
  { value: 'board',    label: 'By stage, in your order' },
]
const sort = computed(() => SORTS.some(o => o.value === route.query.sort) ? String(route.query.sort) : '')
const compact = computed(() => route.query.density === 'compact')
// Finished tasks are tucked away, except the ones finished during this visit
const showFinished = ref(false)
const justFinished = ref(new Set())
const stageOf = (task) => TASK_COLUMNS.findIndex(c => c.value === task.status)
const lanes = computed(() => {
  const list = shownTasks.value.filter(t => t.status !== 'done' || showFinished.value || justFinished.value.has(t.id))
  if (sort.value === 'board') return list.sort((a, b) => stageOf(a) - stageOf(b)) // tasks come in board order
  return list.sort((a, b) => (sort.value === 'priority' ? byPriority(a, b) || byDue(a, b) : byDue(a, b)))
})
const tuckedAway = computed(() => shownTasks.value.length - lanes.value.length)
const stages = computed(() => TASK_COLUMNS.map(col => ({ ...col, count: shownTasks.value.filter(t => t.status === col.value).length })))
// With little to do, the page offers to add tasks right in the lane, and a
// project with only a task or two has nothing worth filtering
const today = useToday()
const tasksLoaded = useLoadedOnce(tasksPending)
const openTasks = computed(() => tasks.value.filter(t => t.status !== 'done' && !isHidden(t.id)).length)
const sparse = computed(() => project.value?.status === 'active' && !filtering.value && tasksLoaded.value && openTasks.value < 3)
const canFilter = computed(() => filtering.value || totalTasks.value > 2)
const filtersOpen = ref(false) // on phones
const announcement = ref('') // for screen readers, after a move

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
const totalShown = computed(() => shownTasks.value.length)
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
  if (fields.status === 'done') justFinished.value = new Set(justFinished.value).add(task.id)
  Object.assign(task, fields)
  if ('assignee_id' in fields) task.assignee = fields.assignee_id ? { id: user.value.id, name: user.value.name } : null
  savingIds.value = new Set(savingIds.value).add(task.id)
  boardError.value = ''
  try {
    Object.assign(task, await request(`/tasks/${task.id}`, { method: 'PATCH', body: fields }))
    if ('status' in fields) {
      announcement.value = `${task.code} moved to ${TASK_COLUMNS[stageOf(task)].label}.`
      await refreshTasks() // it went to the bottom of its new stage
    }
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
  // The menu button is disabled while saving, which drops keyboard focus:
  // put it back once that is enabled again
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

// Drag a card sideways to change its stage (mouse; the arrow and the ⋯ menu do
// the same by touch and keyboard). Sorted "in your order", dragging up or
// down also reorders tasks within a stage.
const dragging = ref(null)    // the task being dragged
const dropTarget = ref(null)  // { status, index, beforeId } among the stage's other tasks
const boardError = ref('')
const reordering = computed(() => sort.value === 'board' && !filtering.value)

function onDragStart(event, task) {
  dragging.value = task
  event.dataTransfer.effectAllowed = 'move'
  event.dataTransfer.setData('text/plain', task.code)
}
function onDragEnd() {
  dragging.value = null
  dropTarget.value = null
}
const othersIn = (status) => tasks.value.filter(t => t.status === status && t.id !== dragging.value?.id && !isHidden(t.id))
function onDragOver(event) {
  if (!dragging.value || !window.matchMedia('(min-width: 1024px)').matches) return
  event.preventDefault()
  event.dataTransfer.dropEffect = 'move'
  const box = event.currentTarget.getBoundingClientRect()
  const col = Math.min(Math.max(Math.floor((event.clientX - box.left) / box.width * TASK_COLUMNS.length), 0), TASK_COLUMNS.length - 1)
  const status = TASK_COLUMNS[col].value
  let index = othersIn(status).length // the end, unless you're putting them in order
  let beforeId = null
  if (reordering.value && status !== 'done') {
    const rows = [...event.currentTarget.querySelectorAll(`[data-status="${status}"]`)].filter(el => Number(el.dataset.taskId) !== dragging.value.id)
    const at = rows.findIndex(el => {
      const r = el.getBoundingClientRect()
      return event.clientY < r.top + r.height / 2
    })
    if (at !== -1) {
      index = at
      beforeId = Number(rows[at].dataset.taskId)
    }
  }
  if (dropTarget.value?.status !== status || dropTarget.value?.index !== index) dropTarget.value = { status, index, beforeId }
}

async function onDrop() {
  const task = dragging.value
  const target = dropTarget.value
  const others = target ? othersIn(target.status) : []
  onDragEnd()
  if (!task || !target) return
  if (task.status === target.status) {
    if (!reordering.value || target.status === 'done') return
    const currentIndex = tasks.value.filter(t => t.status === task.status && !isHidden(t.id)).indexOf(task)
    if (currentIndex === target.index) return // dropped where it was
  }

  // Show the move straight away: take the task out, then put it before the
  // task now at that spot (or after the stage's last task)
  const list = tasks.value.filter(t => t.id !== task.id)
  const before = others[target.index]
  const at = before ? list.indexOf(before) : (others.length ? list.indexOf(others[others.length - 1]) + 1 : list.length)
  if (target.status === 'done') justFinished.value = new Set(justFinished.value).add(task.id)
  task.status = target.status
  list.splice(at, 0, task)
  tasks.value = list
  boardError.value = ''

  try {
    Object.assign(task, await request(`/tasks/${task.id}/move`, { method: 'POST', body: { status: target.status, position: target.index } }))
    refresh() // progress and done counts
    activityFeed.value?.refresh()
  } catch {
    boardError.value = `Couldn't move ${task.code}. The lanes have been reloaded.`
    refreshTasks()
  }
}

// Members
const showMembers = ref(false)
// ?team=1 (from Team) opens it
watch([project, () => route.query.team], ([loaded, open]) => {
  if (!import.meta.client || !loaded || !open) return
  showMembers.value = true
  navigateTo({ query: { ...route.query, team: undefined } }, { replace: true })
}, { immediate: true })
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
  <div :class="project && laneClass(project.color)">
    <!-- Not found / not allowed / failed -->
    <div v-if="error" class="page flex flex-col items-center gap-3 !pt-24 text-center">
      <span class="material-symbols-outlined text-4xl text-muted" aria-hidden="true">{{ [403, 404].includes(error.statusCode) ? 'folder_off' : 'cloud_off' }}</span>
      <p class="text-lg font-semibold text-fg">
        {{ [403, 404].includes(error.statusCode) ? "This project doesn't exist or you're not a member." : "Couldn't load this project." }}
      </p>
      <div class="flex gap-3">
        <button v-if="![403, 404].includes(error.statusCode)" class="btn-secondary" @click="refresh()">Try again</button>
        <NuxtLink to="/projects" class="btn-secondary">Back to projects</NuxtLink>
      </div>
    </div>

    <div v-else-if="!project" class="space-y-1" aria-hidden="true">
      <div class="h-48 animate-pulse bg-surface-2"></div>
      <div v-for="n in 4" :key="n" class="h-20 animate-pulse bg-surface-2/60"></div>
    </div>

    <template v-else>
      <!-- Header, on the project's color -->
      <header class="flex flex-col justify-between gap-6 bg-lane px-4 pb-8 pt-4 text-fg sm:px-8 lg:flex-row lg:items-end lg:gap-12">
        <div class="min-w-0">
          <NuxtLink to="/projects" class="inline-flex min-h-11 items-center gap-1 text-sm font-medium hover:underline">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            Projects
          </NuxtLink>
          <h1 class="mt-1 break-words text-[44px] font-bold leading-none tracking-[-0.03em] sm:text-[64px]">{{ project.name }}</h1>
          <p class="mt-3.5 max-w-2xl whitespace-pre-line text-base sm:text-lg sm:leading-snug"><template v-if="project.description">{{ project.description }}{{ '\n' }}</template><template v-if="project.tasks_total">{{ countWord(project.tasks_done) }} {{ project.tasks_done === 1 ? 'task' : 'tasks' }} finished, {{ left ? `${countWord(left, true)} to go` : 'nothing left to do' }}.</template><template v-else>No tasks yet.</template></p>
        </div>
        <div class="flex shrink-0 flex-col gap-5 lg:max-w-[50%] lg:items-end">
          <dl class="flex flex-wrap gap-x-10 gap-y-3 text-sm lg:justify-end">
            <div v-if="project.status !== 'active'"><dt>Status</dt><dd class="text-base font-semibold">{{ status.label }}</dd></div>
            <div><dt>Team, {{ project.key }}</dt><dd class="text-base font-semibold">{{ people }}</dd></div>
            <div v-if="project.start_date"><dt>Started</dt><dd class="text-base font-semibold">{{ formatDate(project.start_date) }}</dd></div>
            <div><dt>{{ overdue ? 'Late, was due' : 'Finish by' }}</dt><dd :class="['text-base font-semibold', overdue && 'underline decoration-2 underline-offset-4']">{{ formatDate(project.due_date) ?? 'No date' }}</dd></div>
          </dl>
          <div class="flex flex-wrap gap-2">
            <button type="button" class="btn-secondary" @click="showMembers = true">{{ project.can.update ? 'Manage team' : 'View team' }}</button>
            <button type="button" class="btn-secondary" @click="showLabels = true">Labels</button>
            <button v-if="project.can.update" type="button" class="btn-secondary" @click="showEdit = true">Edit</button>
            <button v-if="project.can.delete" type="button" class="btn-secondary" @click="showDelete = true">Delete</button>
          </div>
        </div>
      </header>

      <!-- Tasks -->
      <section aria-labelledby="tasks-heading">
        <h2 id="tasks-heading" class="sr-only">Tasks</h2>
        <div class="flex flex-wrap items-center gap-2 px-4 pt-5 sm:px-8">
          <button class="btn-primary" @click="newTask()">New task</button>
          <div class="segmented" role="group" aria-label="View">
            <button type="button" :aria-pressed="!calendarView" @click="setView('board')">Lanes</button>
            <button type="button" :aria-pressed="calendarView" @click="setView('calendar')">Calendar</button>
          </div>
          <!-- Phones: the filters wait behind a button, so the tasks come first -->
          <button v-if="canFilter" type="button" class="link-button sm:hidden" :aria-expanded="filtersOpen" aria-controls="task-filters" @click="filtersOpen = !filtersOpen">{{ filtersOpen ? 'Hide filters' : 'Filter and sort' }}</button>
          <div v-if="canFilter" id="task-filters" :class="['flex-wrap items-center gap-2 sm:contents', filtersOpen ? 'flex w-full' : 'hidden']">
          <label class="relative w-full sm:w-56">
            <span class="sr-only">Filter tasks by title or code</span>
            <input v-model="search" type="search" class="field-input min-h-11 !rounded-full !py-2" placeholder="Filter by title or code" />
          </label>
          <select aria-label="Filter by assignee" :value="filters.assignee" class="field-input filter" @change="setFilter('assignee', $event.target.value)">
            <option value="">Anyone</option>
            <option value="me">Assigned to me</option>
            <option value="none">Unassigned</option>
            <option v-for="m in project.members" :key="m.id" :value="String(m.id)">{{ m.name }}</option>
          </select>
          <select aria-label="Filter by priority" :value="filters.priority" class="field-input filter" @change="setFilter('priority', $event.target.value)">
            <option value="">Any priority</option>
            <option value="urgent">Urgent</option>
            <option value="high">High</option>
            <option value="medium">Medium</option>
            <option value="low">Low</option>
          </select>
          <select v-if="labels.length || filters.label" aria-label="Filter by label" :value="filters.label" class="field-input filter" @change="setFilter('label', $event.target.value)">
            <option value="">Any label</option>
            <option v-for="l in labels" :key="l.id" :value="String(l.id)">{{ l.name }}</option>
          </select>
          <template v-if="!calendarView">
            <select aria-label="Sort tasks" :value="sort" class="field-input filter" @change="setFilter('sort', $event.target.value)">
              <option v-for="o in SORTS" :key="o.value" :value="o.value">{{ o.label }}</option>
            </select>
            <button type="button" :aria-pressed="compact" class="link-button" @click="setFilter('density', compact ? '' : 'compact')">{{ compact ? 'Roomy rows' : 'Compact rows' }}</button>
          </template>
          </div>
          <button v-if="filtering" type="button" class="link-button" @click="clearFilters">Clear filters</button>
        </div>
        <p v-if="filtering" class="px-4 pt-3 text-sm text-muted sm:px-8" aria-live="polite">Showing {{ totalShown }} of {{ totalTasks }} {{ totalTasks === 1 ? 'task' : 'tasks' }}.</p>
        <p v-if="boardError" role="alert" class="mx-4 mt-3 rounded-xl bg-danger/10 px-4 py-2.5 text-sm text-danger sm:mx-8">{{ boardError }}</p>
        <p class="sr-only" role="status" aria-live="polite">{{ announcement }}</p>

        <div v-if="calendarView" class="px-4 pt-5 sm:px-8">
          <TaskCalendar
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
        </div>

        <template v-else>
          <!-- Stages (wide screens; rows name their stage on phones) -->
          <div class="sticky top-0 z-10 mt-2 hidden grid-cols-4 bg-bg lg:grid">
            <div v-for="s in stages" :key="s.value" class="flex items-center gap-2 py-2 pl-8 pr-3">
              <h3 class="text-lg font-bold text-fg">{{ s.label }} <span class="font-normal tabular-nums text-muted">{{ s.count }}</span></h3>
              <button type="button" class="flex size-9 items-center justify-center rounded-full text-muted transition-colors hover:bg-surface-2 hover:text-fg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg" :aria-label="`New task in ${s.label}`" :title="`New task in ${s.label}`" @click="newTask(s.value)">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
              </button>
            </div>
          </div>
          <p v-if="lanes.length" class="px-4 pb-3 pt-4 text-sm text-muted sm:px-8 lg:hidden">The fuller the bar, the closer to done.</p>
          <div v-else class="h-5 lg:hidden"></div>

          <div v-if="!tasksLoaded" class="space-y-[3px]" aria-hidden="true">
            <div v-for="n in 4" :key="n" class="h-[76px] animate-pulse bg-lane-soft"></div>
          </div>
          <div v-else-if="!lanes.length && !sparse" class="bg-lane-soft px-4 py-14 text-center text-fg sm:px-8">
            <template v-if="filtering">No tasks match these filters.</template>
            <template v-else-if="tuckedAway">Everything here is finished.</template>
            <template v-else>
              <p class="text-lg font-semibold">This lane is empty.</p>
              <p class="mt-1 text-sm">Add the first task and it starts at To do.</p>
            </template>
          </div>
          <div v-else-if="lanes.length" class="relative" @dragover="onDragOver" @drop.prevent="onDrop">
            <ul class="flex flex-col gap-[3px]" aria-label="Tasks">
              <TaskLane
                v-for="task in lanes" :key="task.id"
                :task="task"
                :compact="compact"
                :saving="savingIds.has(task.id)"
                :dragging="dragging?.id === task.id"
                :class="dropTarget?.beforeId === task.id && 'shadow-[inset_0_3px_0_0_rgb(var(--fg))]'"
                @open="openTask(task)"
                @change="changeTask(task, $event)"
                @delete="deleteTask(task)"
                @dragstart="onDragStart($event, task)"
                @dragend="onDragEnd"
              />
            </ul>
            <!-- Where a dragged task would land -->
            <div v-if="dropTarget" class="pointer-events-none absolute inset-y-0 w-1/4 border-x-2 border-fg bg-fg/10" :style="{ left: `${TASK_COLUMNS.findIndex(c => c.value === dropTarget.status) * 25}%` }" aria-hidden="true"></div>
          </div>

          <!-- The next lane, waiting for a task: it starts at To do -->
          <div v-if="sparse" :class="['relative bg-lane-soft px-4 py-5 sm:px-8', lanes.length ? 'mt-[3px]' : 'lg:min-h-[clamp(260px,40vh,440px)] lg:py-8']">
            <div class="absolute inset-y-0 left-0 w-[12.5%] bg-lane" aria-hidden="true"></div>
            <div class="relative">
              <TaskQuickAdd :project="{ id: project.id, name: project.name, open: openTasks }" :today="today" @added="onTaskChanged" />
              <p v-if="!lanes.length" class="mt-4 max-w-xl text-sm text-fg max-lg:sr-only">{{ tuckedAway ? 'Everything so far is finished.' : 'Each task gets its own lane and moves right, from To do to Done.' }}</p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-x-6 gap-y-3 px-4 pt-5 sm:px-8">
            <button v-if="tuckedAway || showFinished" type="button" class="btn-secondary" :aria-expanded="showFinished" @click="showFinished = !showFinished">
              {{ showFinished ? 'Hide finished tasks' : `Show ${tuckedAway} finished` }}
            </button>
            <p v-if="lanes.length" class="hidden text-sm text-muted lg:block">Press a task's arrow, or drag it sideways, to move it along.</p>
          </div>
        </template>
      </section>

      <section aria-labelledby="activity-heading" class="mt-10 border-t border-border px-4 pb-16 pt-8 sm:px-8">
        <h2 id="activity-heading" class="section-title mb-5">Activity</h2>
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
          <button class="btn-primary !py-2.5 !bg-danger hover:!bg-danger/90" :disabled="deleting" @click="confirmDelete">
            {{ deleting ? 'Deleting…' : 'Delete project' }}
          </button>
        </div>
      </AppModal>
    </template>
  </div>
</template>
