<!--
  A project: its tasks grouped by stage, or as a board (?view=board) or
  calendar (?view=calendar). Filters live in the address too. The view and
  whose tasks you see are remembered for each project.
-->
<script setup>
definePageMeta({ middleware: 'auth' })

const route = useRoute()
const apiBase = useRuntimeConfig().public.apiBase
const headers = useApiHeaders()
const { request } = useApi()

const { data: project, error, refresh } = useFetch(() => `/projects/${route.params.id}`, { baseURL: apiBase, headers })
// deep: tasks change in place
const { data: tasks, pending: tasksPending, refresh: refreshTasks } = useFetch(() => `/projects/${route.params.id}/tasks`, { baseURL: apiBase, headers, default: () => [], deep: true })

useHead(() => ({ title: project.value ? `${project.value.name} – Tasklane` : 'Project – Tasklane' }))

const status = computed(() => project.value && projectStatus(project.value.status))
const overdue = computed(() => project.value && isOverdue(project.value))
const doneShare = computed(() => project.value?.tasks_total ? project.value.tasks_done / project.value.tasks_total : 0)
// "2 of 8 done, 1 late": always about every task, whatever is filtered
const progress = computed(() => {
  if (!project.value.tasks_total) return 'No tasks yet'
  const late = tasks.value.filter(t => isTaskLate(t, today.value)).length
  return `${project.value.tasks_done} of ${project.value.tasks_total} done${late ? `, ${late} late` : ''}`
})

// The list, by stage in the board's order; finished tasks wait behind a button.
// On the board tasks are in the order you put them.
const byUrgency = computed(() => route.query.sort === 'priority')
const showDone = ref(false)
const groups = computed(() => TASK_COLUMNS
  .map(s => ({
    ...s,
    tasks: shownTasks.value.filter(t => t.status === s.value).sort((a, b) => s.value === 'done'
      ? (b.completed_at ?? '').localeCompare(a.completed_at ?? '')
      : byUrgency.value ? byPriority(a, b) || byDue(a, b) : byDue(a, b)),
  }))
  .filter(s => s.tasks.length))
const listGroups = computed(() => groups.value.filter(s => s.value !== 'done' || showDone.value))
// Stages folded away in the list, remembered for each project. Done has its
// own button, so it doesn't fold
const foldedChoice = useProjectChoice('folded', () => route.params.id, 365)
const folded = computed(() => foldedChoice.value.split(',').filter(Boolean))
const isFolded = stage => stage !== 'done' && folded.value.includes(stage)
const hiddenInList = task => view.value === 'list' && (task.status === 'done' ? !showDone.value : isFolded(task.status))
const lateCount = list => list.filter(t => isTaskLate(t, today.value)).length
function toggleFold(stage) {
  foldedChoice.value = (isFolded(stage) ? folded.value.filter(s => s !== stage) : [...folded.value, stage]).join(',')
}
const doneCount = computed(() => shownTasks.value.filter(t => t.status === 'done').length)
const pressing = t => t.status !== 'done' && ['high', 'urgent'].includes(t.priority)
const columns = computed(() => TASK_COLUMNS.map(c => ({ ...c, tasks: shownTasks.value.filter(t => t.status === c.value) })))

const today = useToday()
const tasksLoaded = useLoadedOnce(tasksPending)
const openCount = computed(() => tasks.value.filter(t => t.status !== 'done' && !isHidden(t.id)).length)
// With little to do, the form for adding tasks is open from the start
const canAdd = computed(() => !!project.value && canAddTasks(project.value))
const few = computed(() => canAdd.value && project.value?.status === 'active' && !filtering.value && tasksLoaded.value && openCount.value < 3)
const adding = ref(false)
const addForm = computed(() => view.value === 'list' && (few.value || adding.value))
async function onAdded(task) {
  adding.value = true // stays open, even once there are more than a few
  await reload()
  noteIfHidden(task)
}

// A new task the filters or a folded stage hide: say so, and offer to show it
const { added, highlighted, note, clear: clearAdded, point } = useAddedTask()
function noteIfHidden({ id }) {
  const task = tasks.value.find(t => t.id === id)
  if (task && (!matches(task) || hiddenInList(task))) note({ ...task, project: project.value })
  else clearAdded()
}
async function showAdded() {
  const { id, status } = added.value
  clearAdded()
  await clearFilters()
  if (status === 'done') showDone.value = true
  else if (isFolded(status)) toggleFold(status)
  await point(id)
}
// Who a task added here is for, going by whose tasks are shown
const addFor = computed(() => {
  const who = filters.value.assignee
  if (who === 'none') return null
  const person = project.value.members?.find(m => m.id === (who === 'me' ? user.value?.id : Number(who)))
  return person && !canTakeTasks(person) ? null : person
})

// Labels and filters. Whose tasks is always there; the rest opens from the ⋯
// menu. The filters live in the address (?q=&assignee=&priority=&label=),
// so a filtered board survives a reload and can be shared. Whose tasks also
// stays when you leave the project, until the browser closes.
const { data: labels, refresh: refreshLabels } = useFetch(() => `/projects/${route.params.id}/labels`, { baseURL: apiBase, headers, default: () => [] })
const showLabels = ref(false)
const filtersOpen = ref(false)
const savedWho = useProjectChoice('who', () => route.params.id)
const assignee = computed(() => {
  if (route.query.assignee !== undefined) return String(route.query.assignee)
  const who = savedWho.value
  // Someone who has left the project isn't a choice any more
  return ['me', 'none'].includes(who) || project.value?.members?.some(m => String(m.id) === who) ? who : ''
})
const filters = computed(() => ({
  q: String(route.query.q ?? '').trim().toLowerCase(),
  assignee: assignee.value,
  priority: String(route.query.priority ?? ''),
  label: String(route.query.label ?? ''),
}))
const filtering = computed(() => Object.values(filters.value).some(Boolean))
function setFilter(key, value) {
  if (key === 'assignee') savedWho.value = value
  navigateTo({ query: { ...route.query, [key]: value || undefined } }, { replace: true })
}
const moreFilters = computed(() => filtersOpen.value || !!(filters.value.q || filters.value.priority || filters.value.label || byUrgency.value))
function clearFilters() {
  filtersOpen.value = false
  search.value = ''
  savedWho.value = ''
  return navigateTo({ query: { ...route.query, q: undefined, assignee: undefined, priority: undefined, label: undefined, sort: undefined } }, { replace: true })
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

// List, board or calendar, and the calendar's month (?view=calendar&month=2027-03)
const VIEWS = [{ value: 'list', label: 'List' }, { value: 'board', label: 'Board' }, { value: 'calendar', label: 'Calendar' }]
const savedView = useProjectChoice('view', () => route.params.id, 365)
const view = computed(() => [route.query.view, savedView.value].find(v => VIEWS.some(o => o.value === v)) ?? 'list')
const month = computed(() => calendarMonth(route.query.month))
function setView(value) {
  savedView.value = value === 'list' ? '' : value
  navigateTo({ query: { ...route.query, view: value === 'list' ? undefined : value, month: undefined } }, { replace: true })
}
function setMonth(value) {
  navigateTo({ query: { ...route.query, month: value === calendarMonth() ? undefined : value } }, { replace: true })
}
const shownTasks = computed(() => tasks.value.filter(t => !isHidden(t.id) && matches(t)))
const undatedShown = computed(() => shownTasks.value.filter(t => !t.due_on).length)

// Every list here, the counts, the labels and the activity
const reload = () => Promise.all([refreshTasks(), refresh(), activityFeed.value?.refresh()])
const { saving, error: changeError, finished, change, undoFinish, forgetFinished } = useTaskChanges(reload, () => tasks.value)
const { pending: pendingDelete, error: undoError, isHidden, remove, undo } = useUndoableDelete()
const { user } = useAuth()

// The open task, beside the list
const { task: openedTask, open, close } = useOpenTask(tasks)
function openTaskById(id) {
  const task = tasks.value.find(t => t.id === Number(id))
  if (task) open(task)
}
function finishOpened() {
  const t = openedTask.value
  close({ refocus: false })
  change(t, { status: 'done' })
}
function deleteTask(task) {
  if (openedTask.value?.id === task.id) close({ refocus: false })
  forgetFinished(task.id)
  remove(task, { onDeleted: reload })
}

// The full form for a new task: from the quick form, a board column or a day
const dialog = reactive({ open: false, title: '', status: 'todo', dueDate: '' })
const newTask = (details = {}) => Object.assign(dialog, { open: true, title: '', status: 'todo', dueDate: '', ...details })
const addTask = () => { if (view.value === 'list') adding.value = true; else newTask() }
async function onDialogSaved(task) {
  dialog.open = false
  adding.value = false
  await Promise.all([reload(), refreshLabels()])
  noteIfHidden(task)
}

const menu = computed(() => [
  { label: 'Filter and sort', run: showFilters },
  { label: project.value.can.update ? 'Manage team' : 'View team', run: () => { showMembers.value = true } },
  ...canAdd.value ? [{ label: 'Labels', run: () => { showLabels.value = true } }] : [],
  ...project.value.can.update ? [{ label: 'Edit project', run: () => { showEdit.value = true } }] : [],
  ...project.value.can.delete ? [{ label: 'Delete project', danger: true, divider: true, run: () => { showDelete.value = true } }] : [],
])
async function showFilters() {
  filtersOpen.value = true
  await nextTick()
  document.getElementById('task-search')?.focus()
}

// Activity, refreshed after each change made here. Folded away or not is
// remembered, for every project
const activityFeed = ref(null)
const activityHidden = useCookie('tasklane-activity-hidden', { default: () => false, sameSite: 'lax', maxAge: 365 * 86400 })

// Links from search and notifications open a task: /projects/1?task=12
watch([tasksPending, () => route.query.task], async ([loading, id]) => {
  if (!import.meta.client || !id || loading) return
  await navigateTo({ query: { ...route.query, task: undefined } }, { replace: true })
  // Someone may have added it since this list loaded
  if (!tasks.value.some(t => t.id === Number(id))) await refreshTasks()
  // Already open: open it afresh, for a comment that's just come in
  if (openedTask.value?.id === Number(id)) {
    if (!(await mayLeave())) return
    await close({ refocus: false })
    await nextTick()
  }
  openTaskById(id)
}, { immediate: true })

// On the board, drag a card to another column or up and down in its own
// (the card's ⋯ menu and the open task change the stage too)
const dragging = ref(null)    // the task being dragged
const dropTarget = ref(null)  // { status, index, beforeId } among the column's other tasks
const reordering = computed(() => !filtering.value)

function onDragStart(event, task) {
  if (!canEditTask(task) || saving.value.has(task.id)) return event.preventDefault()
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
  if (!dragging.value) return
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
  task.status = target.status
  list.splice(at, 0, task)
  tasks.value = list
  changeError.value = ''

  try {
    Object.assign(task, await request(`/tasks/${task.id}/move`, { method: 'POST', body: { status: target.status, position: target.index } }))
    refresh() // progress and done counts
    activityFeed.value?.refresh()
  } catch {
    changeError.value = `Couldn't move “${task.title}”. The board has been reloaded.`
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
  refreshNuxtData('nav-projects') // its name and color in the side menu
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

    <div v-else-if="!project" class="page" aria-hidden="true">
      <div class="h-40 max-w-[780px] animate-pulse rounded-[18px] bg-surface-2"></div>
      <div v-for="n in 5" :key="n" class="mt-3 h-10 max-w-[780px] animate-pulse rounded-[10px] bg-surface-2"></div>
    </div>

    <div v-else class="flex items-start">
      <div class="page min-w-0 flex-1">
        <div :class="view === 'list' && 'max-w-[780px]'">
          <header class="rounded-[18px] bg-lane-soft px-5 py-5 text-fg sm:px-7 sm:py-6">
            <h1 class="page-title [overflow-wrap:anywhere]">{{ project.name }}</h1>
            <p v-if="project.description" class="mt-2 max-w-2xl whitespace-pre-line text-base">{{ project.description }}</p>
            <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-bg" aria-hidden="true">
              <div class="h-full origin-left rounded-full bg-lane-strong transition-transform duration-300 ease-out-strong" :style="{ transform: `translateX(${(doneShare - 1) * 100}%)` }"></div>
            </div>
            <p class="mt-2.5 flex flex-wrap gap-x-5 gap-y-1 text-sm">
              <span class="font-semibold">{{ progress }}</span>
              <span v-if="project.status !== 'active'">{{ status.label }}</span>
              <span v-if="!canAdd">View only</span>
              <span v-if="project.due_date" :class="overdue && 'font-semibold'">{{ overdue ? 'Late, was due' : 'Finish by' }} {{ formatDate(project.due_date) }}</span>
            </p>
          </header>

          <section aria-labelledby="tasks-heading">
            <h2 id="tasks-heading" class="sr-only">Tasks</h2>
            <div class="mt-5 flex flex-wrap items-center gap-2">
              <div class="segmented max-sm:w-full" role="group" aria-label="View">
                <button v-for="v in VIEWS" :key="v.value" type="button" class="justify-center max-sm:!min-h-11 max-sm:flex-1" :aria-pressed="view === v.value" @click="setView(v.value)">{{ v.label }}</button>
              </div>
              <select aria-label="Whose tasks" class="field-input filter" @change="setFilter('assignee', $event.target.value)">
                <option value="" :selected="!filters.assignee">Everyone</option>
                <option value="me" :selected="filters.assignee === 'me'">Just me</option>
                <option v-for="m in project.members.filter(m => m.id !== user?.id)" :key="m.id" :value="String(m.id)" :selected="filters.assignee === String(m.id)">{{ m.name }}</option>
                <option value="none" :selected="filters.assignee === 'none'">Nobody yet</option>
              </select>
              <ActionMenu :label="`More for ${project.name}`" :items="menu" />
              <button v-if="canAdd && !addForm" type="button" class="btn-primary ml-auto" @click="addTask">New task</button>
            </div>

            <div v-if="moreFilters" class="mt-3 flex flex-wrap items-center gap-2" role="group" aria-label="Filter and sort">
              <label class="w-full sm:w-52">
                <span class="sr-only">Title or code</span>
                <input id="task-search" v-model="search" type="search" class="field-input min-h-11 !py-2" placeholder="Title or code" />
              </label>
              <select aria-label="Priority" class="field-input filter" @change="setFilter('priority', $event.target.value)">
                <option v-for="p in ['', 'urgent', 'high', 'medium', 'low']" :key="p" :value="p" :selected="filters.priority === p">{{ p ? p[0].toUpperCase() + p.slice(1) : 'Any priority' }}</option>
              </select>
              <select v-if="labels.length || filters.label" aria-label="Label" class="field-input filter" @change="setFilter('label', $event.target.value)">
                <option value="" :selected="!filters.label">Any label</option>
                <option v-for="l in labels" :key="l.id" :value="String(l.id)" :selected="filters.label === String(l.id)">{{ l.name }}</option>
              </select>
              <select v-if="view === 'list'" aria-label="Sort tasks" class="field-input filter" @change="setFilter('sort', $event.target.value)">
                <option value="" :selected="!byUrgency">Soonest due first</option>
                <option value="priority" :selected="byUrgency">Most urgent first</option>
              </select>
              <button type="button" class="link-button" @click="clearFilters">Clear</button>
            </div>
            <!-- Above every view: how much the filters hide -->
            <p v-if="filtering && !totalShown && tasksLoaded" class="mt-7 text-base text-muted"><span role="status">No tasks match.</span> <button type="button" class="link-button" @click="clearFilters">Clear filters</button></p>
            <p v-else-if="filtering" class="mt-3 text-sm text-muted" aria-live="polite">Showing {{ totalShown }} of {{ totalTasks }} {{ totalTasks === 1 ? 'task' : 'tasks' }}.</p>

            <TaskCalendar
              v-if="view === 'calendar'" class="mt-6"
              :tasks="shownTasks"
              :month="month"
              :saving-ids="saving"
              :loading="tasksPending"
              :undated="undatedShown"
              :can-create="canAdd"
              @update:month="setMonth"
              @open="open"
              @create="newTask({ dueDate: $event })"
              @move="(task, day) => change(task, { due_date: day })"
            />

            <div v-else-if="!tasksLoaded" class="mt-6 space-y-3" aria-hidden="true">
              <div v-for="n in 5" :key="n" class="h-10 animate-pulse rounded-[10px] bg-surface-2"></div>
            </div>

            <!-- Board -->
            <div v-else-if="view === 'board'" v-show="totalShown || !filtering" class="custom-scrollbar -mx-4 mt-6 overflow-x-auto px-4 pb-3 sm:-mx-8 sm:px-8 lg:mx-0 lg:px-0">
              <div class="grid min-w-[880px] grid-cols-4 lg:min-w-[660px]" @dragover="onDragOver" @drop.prevent="onDrop">
                <section v-for="c in columns" :key="c.value" :aria-labelledby="`col-${c.value}`" :class="['min-h-[320px] min-w-0 rounded-xl px-1 pb-1 transition-colors', dropTarget?.status === c.value && 'bg-lane-soft']">
                  <div class="flex items-center justify-between py-1.5 pl-1">
                    <h3 :id="`col-${c.value}`" class="text-base font-[650] text-fg">{{ c.label }} <span class="font-normal tabular-nums text-muted">{{ c.tasks.length }}</span></h3>
                    <button v-if="canAdd" type="button" class="flex size-9 items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-fg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg" :aria-label="`New task in ${c.label}`" :title="`New task in ${c.label}`" @click="newTask({ status: c.value })">
                      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
                    </button>
                  </div>
                  <ul class="space-y-2">
                    <li
                      v-for="t in c.tasks" :key="t.id" :draggable="canEditTask(t)" :data-task-id="t.id" :data-status="t.status"
                      :class="['relative rounded-xl border bg-bg transition-opacity', openedTask?.id === t.id ? 'border-accent' : 'border-border', (dragging?.id === t.id || saving.has(t.id)) && 'opacity-50', dropTarget?.beforeId === t.id && 'shadow-[0_-3px_0_0_rgb(var(--accent))]']"
                      @dragstart="onDragStart($event, t)" @dragend="onDragEnd"
                    >
                      <!-- Its ::after covers the card, so all of it opens the task -->
                      <button type="button" class="task-open !min-h-0 w-full !px-3 after:absolute after:inset-0 after:rounded-xl" @click="open(t)">
                        <span :class="['block pr-8 font-medium leading-snug [overflow-wrap:anywhere]', t.status === 'done' ? 'text-muted line-through' : 'text-fg']">{{ t.title }}</span>
                        <span v-if="pressing(t)" class="mt-1 block text-sm font-semibold capitalize text-fg">{{ t.priority }}<span class="sr-only"> priority</span></span>
                        <span class="mt-1 block text-sm text-muted">{{ assigneeLabel(t, user?.id) }}, <span :class="isTaskLate(t, today) && 'font-semibold text-danger'">{{ duePhrase(t, today) }}</span></span>
                      </button>
                      <TaskLabelChips v-if="t.labels?.length" :labels="t.labels" class="px-3 pb-2.5 [overflow-wrap:anywhere]" />
                      <span class="absolute right-0 top-0.5 z-[1]"><TaskActionsMenu :task="t" :disabled="saving.has(t.id)" @open="open(t)" @change="change(t, $event)" @delete="deleteTask(t)" /></span>
                    </li>
                  </ul>
                </section>
              </div>
            </div>

            <!-- List -->
            <template v-else>
              <TaskQuickAdd v-if="addForm" class="card mt-5" :projects="[project]" :today="today" :assignee="addFor" :closable="!few" @added="onAdded" @details="newTask" @close="adding = false" />
              <div class="task-list">
                <section v-for="g in listGroups" :key="g.value" :aria-labelledby="`stage-${g.value}`" class="card mt-5">
                  <h3 :id="`stage-${g.value}`" class="section-title">
                    <template v-if="g.value === 'done'">{{ g.label }} <span class="ml-1 text-base font-normal tabular-nums text-muted">{{ g.tasks.length }}</span></template>
                    <FoldButton v-else :open="!isFolded(g.value)" :controls="`tasks-${g.value}`" @toggle="toggleFold(g.value)">
                      <StageBar :status="g.value" silent />{{ g.label }} <span class="text-base font-normal tabular-nums text-muted">{{ g.tasks.length }}</span>
                      <!-- Late tasks still show when folded -->
                      <span v-if="isFolded(g.value) && lateCount(g.tasks)" class="text-base font-semibold text-danger">{{ lateCount(g.tasks) }} late</span>
                    </FoldButton>
                  </h3>
                  <ul v-show="!isFolded(g.value)" :id="`tasks-${g.value}`" class="mt-1.5">
                    <TaskRow
                      v-for="t in g.tasks" :key="t.id" :task="t" :today="today" hide-project :current="openedTask?.id === t.id" :highlight="highlighted === t.id" :saving="saving.has(t.id)"
                      @open="open(t)" @change="change(t, $event)" @delete="deleteTask(t)"
                    />
                  </ul>
                </section>
              </div>
              <p v-if="!openCount && doneCount" class="mt-7 text-base text-muted">Everything here is done.</p>
              <button v-if="doneCount" type="button" class="link-button -ml-2 mt-6" :aria-expanded="showDone" @click="showDone = !showDone">{{ showDone ? 'Hide done tasks' : `Show ${doneCount} done` }}</button>
            </template>
          </section>

          <section aria-labelledby="activity-heading" class="card mt-8 max-w-[780px]">
            <h2 id="activity-heading" class="section-title">
              <FoldButton :open="!activityHidden" controls="activity-feed" @toggle="activityHidden = !activityHidden">Activity</FoldButton>
            </h2>
            <div v-show="!activityHidden" id="activity-feed" class="mt-5">
              <ProjectActivity ref="activityFeed" :project-id="project.id" @open-task="openTaskById" />
            </div>
          </section>
        </div>
      </div>

      <TaskPanel :task="openedTask" :wide="view !== 'list'" :today="today" @close="close()" @changed="reload(); refreshLabels()" @finish="finishOpened" @delete="deleteTask(openedTask)" />

      <UndoNotice :pending="pendingDelete" :finished="finished" :added="added" :error="changeError || undoError" @undo-finish="undoFinish" @undo-delete="undo" @show-added="showAdded" @dismiss="changeError = undoError = ''" />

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
        :open="dialog.open"
        :project="project"
        :default-title="dialog.title"
        :default-status="dialog.status"
        :default-due-date="dialog.dueDate"
        :default-assignee-id="addFor?.id"
        @close="dialog.open = false"
        @saved="onDialogSaved"
      />

      <AppModal :open="showDelete" title="Delete project?" :persistent="deleting" @close="showDelete = false">
        <p class="text-sm text-muted">
          <span class="font-semibold text-fg">{{ project.name }}</span> and its {{ project.tasks_total }}
          {{ project.tasks_total === 1 ? 'task' : 'tasks' }} will be deleted for everyone. This can't be undone.
        </p>
        <p v-if="deleteError" class="mt-3 text-sm text-danger">{{ deleteError }}</p>
        <div class="mt-6 flex justify-end gap-3">
          <button class="btn-secondary" :disabled="deleting" @click="showDelete = false">Cancel</button>
          <button class="btn-primary !py-2.5 !bg-danger !text-bg hover:!bg-danger/90" :disabled="deleting" @click="confirmDelete">
            {{ deleting ? 'Deleting…' : 'Delete project' }}
          </button>
        </div>
      </AppModal>
    </div>
  </div>
</template>
