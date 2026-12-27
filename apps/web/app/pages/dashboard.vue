<!--
  Home: what's late and due today in one sentence, then every open task in
  your projects by due date. ?who= keeps only one person's: "me", "none" or
  someone's id. The last choice is remembered until the browser closes.
  Beside them: the week ahead, for the same people, and everyone's progress.
-->
<script setup>
definePageMeta({ middleware: 'auth' })
useHead({ title: 'Home – Tasklane' })

const route = useRoute()
const { user } = useAuth()
const today = useToday()
const { data, error, refresh } = useFetch('/timeline', { baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders(), deep: true })
const { counts, refresh: refreshTaskCounts } = useMyTaskCounts()
const { data: navProjects, refresh: refreshProgress } = useNavProjects()
const underway = computed(() => navProjects.value.filter(p => ['active', 'on_hold'].includes(p.status)))
const reload = () => Promise.all([refresh(), refreshTaskCounts(), refreshProgress()])

const projects = computed(() => data.value?.projects ?? [])
const addable = computed(() => projects.value.filter(canAddTasks)) // not where you're a viewer
const allTasks = computed(() => (data.value?.tasks ?? []).filter(t => t.status !== 'done' && !isHidden(t.id)))

// Whose tasks
const savedWho = useCookie('tasklane-home-who', { default: () => '', sameSite: 'lax' })
const who = computed(() => {
  if (route.query.who !== undefined) return String(route.query.who)
  const saved = String(savedWho.value ?? '')
  // Someone without open tasks here (or from another account) isn't a choice
  return ['me', 'none'].includes(saved) || people.value.some(p => String(p.id) === saved) ? saved : ''
})
function setWho(value) {
  savedWho.value = value
  return navigateTo({ query: { ...route.query, who: value || undefined } }, { replace: true })
}
const people = computed(() => {
  const byId = new Map()
  for (const t of data.value?.tasks ?? []) if (t.assignee && t.assignee.id !== user.value?.id) byId.set(t.assignee.id, t.assignee)
  return [...byId.values()].sort((a, b) => a.name.localeCompare(b.name))
})
const tasks = computed(() => allTasks.value.filter((t) => {
  if (!who.value) return true
  if (who.value === 'none') return !t.assignee
  return t.assignee?.id === (who.value === 'me' ? user.value?.id : Number(who.value))
}))

// "Two tasks are late, one is due today"
const headline = computed(() => {
  if (!tasks.value.length) {
    if (who.value) return who.value === 'me' ? 'Nothing is on your plate' : 'Nothing to do'
    if (finished.value.length || counts.value?.done) return 'Everything is done'
    return counts.value ? 'Nothing to do yet' : 'Nothing to do' // not known until the counts are here
  }
  const late = tasks.value.filter(t => isTaskLate(t, today.value)).length
  const due = tasks.value.filter(t => t.due_on === today.value).length
  const say = (n, lower) => `${countWord(n, lower)}${lower ? '' : n === 1 ? ' task' : ' tasks'} ${n === 1 ? 'is' : 'are'}`
  if (late && due) return `${say(late)} late, ${say(due, true)} due today`
  if (late) return `${say(late)} late`
  if (due) return `${say(due)} due today`
  return 'Nothing is late or due today'
})
// The headline counts everyone's: say how many of those are yours
const yours = computed(() => {
  const isMine = t => t.assignee?.id === user.value?.id
  if (who.value || tasks.value.every(isMine)) return ''
  const pressing = tasks.value.filter(t => t.due_on && t.due_on <= today.value)
  const mine = pressing.filter(isMine)
  if (!pressing.length) return ''
  if (!mine.length) return pressing.length === 1 ? "It isn't yours." : 'None of them are yours.'
  if (mine.length === pressing.length) return pressing.length === 1 ? "It's yours." : "They're all yours."
  const late = mine.filter(t => t.due_on < today.value).length
  return `Yours: ${[late && `${late} late`, mine.length - late && `${mine.length - late} due today`].filter(Boolean).join(', ')}.`
})

// What's pressing first; the rest waits behind a button, unless it's short
const groups = computed(() => DUE_GROUPS
  .map(g => ({ ...g, tasks: tasks.value.filter(t => dueGroup(t.due_on, today.value) === g.key).sort(byDue) }))
  .filter(g => g.tasks.length))
const isLater = g => ['later', 'none'].includes(g.key)
const laterCount = computed(() => groups.value.filter(isLater).reduce((n, g) => n + g.tasks.length, 0))
const canHideLater = computed(() => tasks.value.length > 8 && laterCount.value > 0 && laterCount.value < tasks.value.length)
const showLater = ref(false)
const shownGroups = computed(() => groups.value.filter(g => !canHideLater.value || showLater.value || !isLater(g)))

const { saving, error: changeError, finished, change, undoFinish, forgetFinished } = useTaskChanges(reload, () => data.value?.tasks ?? [])
const { pending: pendingDelete, error: undoError, isHidden, remove, undo } = useUndoableDelete()
const { task: openedTask, open, close } = useOpenTask(tasks)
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

// Adding: the form is open from the start while there's little to do
const few = computed(() => !who.value && allTasks.value.length < 3)
const adding = ref(false)
// It's for whoever's tasks are shown, so it shows up too
const addFor = computed(() => {
  if (who.value === 'none') return null
  return who.value === 'me' ? user.value : people.value.find(p => p.id === Number(who.value))
})
async function onAdded(task) {
  adding.value = true // stays open, even once there are more than a few
  await reload()
  noteIfHidden(task)
}
const dialog = reactive({ open: false, project: null, title: '', dueDate: '' })
const addDetails = details => Object.assign(dialog, { open: true, ...details })
async function onDialogSaved(task) {
  dialog.open = false
  adding.value = false
  await reload()
  noteIfHidden(task)
}

// A new task that isn't in the list as it is now: say where it went, and
// offer to show it. Also for one added from the bar at the top of a phone.
const { added, highlighted, note, clear: clearAdded, point } = useAddedTask()
const { lastAdded } = useTasksChanged()
watch(lastAdded, task => task && noteIfHidden(task))
function noteIfHidden(task) {
  if (!shownGroups.value.some(g => g.tasks.some(t => t.id === task.id))) note(task)
  else clearAdded()
}
async function showAdded() {
  const { id, project } = added.value
  clearAdded()
  if (!allTasks.value.some(t => t.id === id)) return navigateTo(`/projects/${project.id}`) // already done, say
  if (!tasks.value.some(t => t.id === id)) await setWho('')
  showLater.value ||= groups.value.some(g => isLater(g) && g.tasks.some(t => t.id === id))
  await point(id)
}
</script>

<template>
  <div class="flex items-start">
    <div class="page min-w-0 flex-1">
      <div class="home max-w-[1160px]">
        <div v-if="error && !data" class="pt-16 text-center">
          <p class="section-title">Couldn't load your tasks.</p>
          <button type="button" class="btn-secondary mt-4" @click="refresh()">Try again</button>
        </div>

        <div v-else-if="!data" aria-hidden="true">
          <div class="mb-9 h-11 max-w-xl animate-pulse rounded-[10px] bg-surface-2"></div>
          <div v-for="n in 6" :key="n" class="mb-2 h-10 animate-pulse rounded-[10px] bg-surface-2"></div>
        </div>

        <div v-else-if="!projects.length" class="pt-8">
          <h1 class="page-title">Start with a project</h1>
          <p class="mt-3 max-w-xl text-base text-muted">Then add its tasks. They'll all show up here, soonest due first, along with those from projects other people add you to.</p>
          <NuxtLink to="/projects?new=1" class="btn-primary mt-6">Create a project</NuxtLink>
        </div>

        <template v-else>
          <p class="text-base text-muted">{{ dayLabel(today) }}</p>
          <div class="mt-1 flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
            <h1 class="page-title min-w-[min(100%,20rem)] flex-1" aria-live="polite">{{ headline }}</h1>
            <div class="flex items-center gap-2">
              <select v-if="!few" aria-label="Whose tasks" class="field-input filter" @change="setWho($event.target.value)">
                <option value="" :selected="!who">Everyone</option>
                <option value="me" :selected="who === 'me'">Just me</option>
                <option v-for="p in people" :key="p.id" :value="p.id" :selected="who === String(p.id)">{{ p.name }}</option>
                <option value="none" :selected="who === 'none'">Nobody yet</option>
              </select>
              <button v-if="addable.length && !few && !adding" type="button" class="btn-primary max-lg:hidden" @click="adding = true">New task</button>
            </div>
          </div>

          <p v-if="yours" class="mt-2 text-base text-muted">{{ yours }}</p>

          <div class="home-columns mt-6">
            <div class="space-y-5">
              <TaskQuickAdd v-if="addable.length && (few || adding)" class="card" :projects="addable" :today="today" :assignee="addFor" :closable="!few" @added="onAdded" @details="addDetails" @close="adding = false" />

              <div v-if="shownGroups.length" class="task-list space-y-5">
                <section v-for="g in shownGroups" :key="g.key" :aria-labelledby="`due-${g.key}`" class="card">
                  <h2 :id="`due-${g.key}`" class="section-title mb-1.5">{{ g.label }}</h2>
                  <ul>
                    <TaskRow
                      v-for="t in g.tasks" :key="t.id" :task="t" :today="today" :current="openedTask?.id === t.id" :highlight="highlighted === t.id" :saving="saving.has(t.id)"
                      @open="open(t)" @change="change(t, $event)" @delete="deleteTask(t)"
                    />
                  </ul>
                </section>
              </div>
              <button v-if="canHideLater" type="button" class="link-button" :aria-expanded="showLater" @click="showLater = !showLater">
                {{ showLater ? 'Hide what comes later' : `Show ${laterCount} more for later` }}
              </button>
              <StageLegend v-if="tasks.length" />
              <p v-if="who && !tasks.length" class="text-base text-muted">
                No open tasks {{ who === 'none' ? 'are without anyone' : 'here' }}. <button type="button" class="link-button" @click="setWho('')">See everyone's</button>
              </p>
            </div>
            <aside class="space-y-5" aria-label="At a glance">
              <WeekStrip v-if="tasks.length" :tasks="tasks" :today="today" @open="open" />
              <ProjectProgress v-if="underway.length" :projects="underway" />
            </aside>
          </div>
        </template>
      </div>
    </div>

    <TaskPanel :task="openedTask" :today="today" @close="close()" @changed="reload" @finish="finishOpened" @delete="deleteTask(openedTask)" />

    <UndoNotice :pending="pendingDelete" :finished="finished" :added="added" :error="changeError || undoError" @undo-finish="undoFinish" @undo-delete="undo" @show-added="showAdded" @dismiss="changeError = undoError = ''" />
    <TaskFormModal :open="dialog.open" :project="dialog.project" :default-title="dialog.title" :default-due-date="dialog.dueDate" :default-assignee-id="addFor?.id" @close="dialog.open = false" @saved="onDialogSaved" />
  </div>
</template>
