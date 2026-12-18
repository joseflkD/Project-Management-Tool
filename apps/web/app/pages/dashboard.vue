<script setup>
definePageMeta({ middleware: 'auth' })
useHead({ title: 'Dashboard – Tasklane' })

const { user } = useAuth()
const { data: stats, pending: statsPending, refresh: refreshStats } = useFetch('/dashboard/stats', { baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders() })
const { data: activity, error: activityError, refresh: refreshActivity } = useFetch('/dashboard/activity', { baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders() })
const { data: tasksData, refresh: refreshTasks } = useFetch('/tasks/my', { baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders() })
const { refresh: refreshTaskCounts } = useMyTaskCounts()

// Task dialog: "Create New Task" (pick a project) or open one of my tasks
const taskDialog = reactive({ open: false, task: null })
async function onTaskChanged() {
  taskDialog.open = false
  await Promise.all([refreshStats(), refreshTasks(), refreshTaskCounts(), refreshActivity()])
}

// Not done yet, across the user's projects
const openTaskCount = computed(() => (stats.value?.todo ?? 0) + (stats.value?.in_progress ?? 0) + (stats.value?.review ?? 0))

// Compute greeting based on current hour
const greeting = computed(() => {
  const hour = new Date().getHours()
  if (hour >= 5 && hour < 12) return 'Good morning'
  if (hour >= 12 && hour < 17) return 'Good afternoon'
  if (hour >= 17 && hour < 21) return 'Good evening'
  return 'Good night'
})

const userName = computed(() => user.value?.name?.split(' ')[0] || 'there')

// What's on your plate: open tasks assigned to you, and how many are late
const today = new Date().toLocaleDateString('en-CA') // YYYY-MM-DD, local
const myOpen = computed(() => (tasksData.value ?? []).filter(t => t.status !== 'done'))
const myOverdue = computed(() => myOpen.value.filter(t => t.due_on && t.due_on < today).length)

// Colour classes per tone, written out in full so Tailwind keeps them
const toneClasses = {
  accent:  { text: 'text-accent-fg',  soft: 'bg-accent/10 text-accent-fg border-accent/20',   bar: 'bg-accent' },
  success: { text: 'text-success', soft: 'bg-success/10 text-success border-success/20', bar: 'bg-success' },
  warning: { text: 'text-warning', soft: 'bg-warning/10 text-warning border-warning/20', bar: 'bg-warning' },
  danger:  { text: 'text-danger',  soft: 'bg-danger/10 text-danger border-danger/20',    bar: 'bg-danger' },
  muted:   { text: 'text-muted',   soft: 'bg-surface-2 text-muted border-border',        bar: 'bg-muted' },
}

// Kanban: group tasks by status
const kanbanColumns = computed(() => {
  const tasks = tasksData.value || []
  const cols = [
    { column: 'To do',       key: 'todo',        tone: 'muted' },
    { column: 'In progress', key: 'in_progress', tone: 'accent' },
    { column: 'Review',      key: 'review',      tone: 'warning' },
  ]
  return cols.map(col => ({
    ...col,
    tasks: tasks.filter(t => t.status === col.key),
    count: tasks.filter(t => t.status === col.key).length,
  }))
})


// The three numbers at the top. Velocity is story points finished in the
// last 14 days, compared with the 14 days before (see DashboardController).
const kpiCards = computed(() => {
  const s = stats.value
  const urgent = s?.critical_bugs ?? 0
  return [
    {
      label: 'Points completed', value: s?.velocity, unit: 'pts', note: 'Last 14 days',
      change: s?.velocity_change ?? null,
    },
    {
      label: 'Open bugs', value: s?.open_bugs,
      note: urgent ? `${urgent} urgent` : 'None urgent', noteTone: urgent ? 'danger' : 'muted',
    },
    { label: 'Active projects', value: s?.active_projects, link: { to: '/projects', label: 'View projects' } },
  ]
})

const taskDistribution = computed(() => [
  { label: 'To do',       pct: stats.value?.todo_pct ?? 0, count: stats.value?.todo ?? 0,        tone: 'muted' },
  { label: 'In progress', pct: stats.value?.prog_pct ?? 0, count: stats.value?.in_progress ?? 0, tone: 'accent' },
  { label: 'Review',      pct: stats.value?.rev_pct ?? 0,  count: stats.value?.review ?? 0,      tone: 'warning' },
  { label: 'Done',        pct: stats.value?.done_pct ?? 0, count: stats.value?.done ?? 0,        tone: 'success' },
])

// The API sends deadline colours as red / yellow / blue, and priorities in capitals
const deadlineTone = { red: 'danger', yellow: 'warning', blue: 'accent' }
const sentenceCase = (word) => word ? word[0] + word.slice(1).toLowerCase() : ''
</script>

<template>
  <div class="p-6 lg:px-10 space-y-8">
    <!-- Greeting & Action -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4">
      <div>
        <h1 class="text-3xl font-bold text-fg tracking-tight">{{ greeting }}, {{ userName }}</h1>
        <p class="text-muted mt-1">
          <template v-if="!tasksData">&nbsp;</template>
          <template v-else-if="!myOpen.length">Nothing is assigned to you right now.</template>
          <template v-else>
            You have {{ myOpen.length }} open {{ myOpen.length === 1 ? 'task' : 'tasks' }}<template v-if="myOverdue">, <NuxtLink to="/my-tasks" class="font-medium text-danger hover:underline">{{ myOverdue }} overdue</NuxtLink></template>.
          </template>
        </p>
      </div>
      <button type="button" @click="Object.assign(taskDialog, { open: true, task: null })" class="flex items-center gap-2 px-4 py-2.5 bg-accent hover:bg-accent-hover text-white text-sm font-semibold rounded-lg shadow-lg shadow-accent/25 transition-all active:scale-95">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
        New task
      </button>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div v-for="card in kpiCards" :key="card.label" class="bg-surface rounded-xl p-5 border border-border flex flex-col">
        <p class="text-muted text-sm font-medium">{{ card.label }}</p>
        <p class="mt-2 text-fg text-3xl font-bold tabular-nums">
          <span v-if="card.value === undefined" class="inline-block h-8 w-16 animate-pulse rounded bg-surface-2 align-middle" aria-label="Loading"></span>
          <template v-else>{{ card.value }}<span v-if="card.unit" class="ml-1 text-base font-semibold text-muted">{{ card.unit }}</span></template>
        </p>
        <p class="mt-1 flex flex-wrap items-center gap-x-2 text-sm">
          <span v-if="card.note" :class="toneClasses[card.noteTone ?? 'muted'].text">{{ card.note }}</span>
          <span v-if="card.change" :class="['w-full font-medium', card.change > 0 ? 'text-success' : 'text-danger']">
            <span class="material-symbols-outlined align-[-3px] text-[16px]" aria-hidden="true">{{ card.change > 0 ? 'trending_up' : 'trending_down' }}</span>
            {{ card.change > 0 ? '+' : '' }}{{ card.change }}% <span class="font-normal text-muted">vs the 14 days before</span>
          </span>
          <NuxtLink v-if="card.link" :to="card.link.to" class="font-medium text-accent-fg hover:underline">{{ card.link.label }}</NuxtLink>
        </p>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <!-- Upcoming deadlines -->
      <div class="bg-surface rounded-xl border border-border p-6 flex flex-col">
        <h3 class="text-fg font-semibold text-lg">Upcoming deadlines</h3>
        <p class="text-muted text-sm">The next open tasks with a due date</p>
        <div v-if="!stats" class="mt-5 flex flex-col gap-2" aria-hidden="true">
          <div v-for="i in 3" :key="i" class="h-12 animate-pulse rounded-lg bg-surface-2"></div>
        </div>
        <p v-else-if="!stats.deadlines?.length" class="mt-5 text-sm text-muted">No open task has a due date coming up.</p>
        <ul v-else class="mt-4 -mx-2 flex flex-col">
          <li v-for="deadline in stats.deadlines" :key="deadline.id">
            <NuxtLink :to="`/projects/${deadline.project_id}?task=${deadline.id}`"
              class="flex items-center gap-3 rounded-lg p-2 transition-colors hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent">
              <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium text-fg">{{ deadline.title }}</span>
                <span class="text-xs text-muted"><span class="font-mono">{{ deadline.code }}</span> · due {{ deadline.date }}</span>
              </span>
              <span :class="['shrink-0 rounded px-2 py-0.5 text-xs font-semibold border', toneClasses[deadlineTone[deadline.color] ?? 'accent'].soft]">
                {{ sentenceCase(deadline.priority) }}<span class="sr-only"> priority</span>
              </span>
            </NuxtLink>
          </li>
        </ul>
      </div>

      <!-- Task Distribution -->
      <div class="bg-surface rounded-xl border border-border p-6">
        <div class="flex justify-between items-start mb-6">
          <div>
            <h3 class="text-fg font-semibold text-lg">Task distribution</h3>
            <p class="text-muted text-sm">{{ openTaskCount }} open {{ openTaskCount === 1 ? 'task' : 'tasks' }} across your projects</p>
          </div>
        </div>
        <div class="space-y-5">
          <div v-for="item in taskDistribution" :key="item.label" class="grid grid-cols-[88px_1fr_40px] items-center gap-4">
            <span class="text-sm font-medium text-muted">{{ item.label }}</span>
            <div class="h-2.5 w-full bg-surface-2 rounded-full overflow-hidden">
              <div :class="['h-full rounded-full', toneClasses[item.tone].bar]" :style="{ width: item.pct + '%' }"></div>
            </div>
            <span class="text-sm font-bold text-fg text-right">{{ item.count }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Kanban & Feed -->
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 pb-6">
      <div class="xl:col-span-2 flex flex-col gap-4">
        <div class="flex items-center justify-between">
          <h3 class="text-fg text-lg font-bold">My active tasks</h3>
          <NuxtLink class="text-accent-fg text-sm font-semibold hover:underline" to="/my-tasks">View all</NuxtLink>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 h-full">
          <div v-for="column in kanbanColumns" :key="column.column" class="flex flex-col gap-3 rounded-xl bg-surface-2/60 p-3">
            <div class="flex items-center justify-between px-1">
              <span :class="['flex items-center gap-2 text-sm font-semibold', toneClasses[column.tone].text]">
                <span :class="['size-1.5 rounded-full', toneClasses[column.tone].bar]"></span>
                {{ column.column }}
              </span>
              <span class="bg-surface border border-border text-fg text-xs px-2 py-0.5 rounded-full">{{ column.count }}</span>
            </div>
            <!-- Empty state -->
            <div v-if="column.tasks.length === 0" class="rounded-lg border border-dashed border-border text-center text-muted text-xs py-6">
              No tasks
            </div>
            <!-- Task cards -->
            <div v-for="task in column.tasks" :key="task.id"
              role="button" tabindex="0" :aria-label="`${task.code}: ${task.title}. Open task`"
              @click="Object.assign(taskDialog, { open: true, task })"
              @keydown.enter.prevent="Object.assign(taskDialog, { open: true, task })"
              :class="['relative overflow-hidden p-3 rounded-lg bg-surface border shadow-sm transition-colors cursor-pointer group',
                column.key === 'in_progress' ? 'border-accent/40' : 'border-border hover:border-accent/50']">
              <div v-if="column.key === 'in_progress'" class="absolute left-0 top-0 bottom-0 w-1 bg-accent"></div>
              <div class="flex justify-between items-start mb-2" :class="column.key === 'in_progress' ? 'pl-2' : ''">
                <span class="text-[11px] font-bold px-1.5 py-0.5 rounded bg-accent/15 text-accent-fg">{{ task.code }}</span>
                <span class="material-symbols-outlined text-muted text-[16px] opacity-0 group-hover:opacity-100" aria-hidden="true">edit</span>
              </div>
              <p :class="['text-sm font-medium leading-snug mb-3 text-fg', column.key === 'in_progress' ? 'pl-2' : '']">{{ task.title }}</p>
              <div class="flex items-center justify-between mt-auto" :class="column.key === 'in_progress' ? 'pl-2' : ''">
                <div class="flex -space-x-2">
                  <div v-if="task.assignee?.avatar_url" class="size-6 rounded-full bg-cover bg-center ring-2 ring-surface" :style="{ backgroundImage: 'url(' + task.assignee.avatar_url + ')' }"></div>
                  <div v-else class="size-6 rounded-full bg-surface-2 ring-2 ring-surface flex items-center justify-center text-[11px] text-muted font-bold">
                    {{ task.assignee?.name?.[0] ?? '?' }}
                  </div>
                </div>
                <span v-if="task.due_date" class="text-xs font-mono text-muted">{{ task.due_date }}</span>
                <span v-if="task.comments_count" class="flex items-center gap-1 text-muted text-xs">
                  <span class="material-symbols-outlined text-[14px]" aria-hidden="true">chat_bubble</span>{{ task.comments_count }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Right Panel -->
      <div class="flex flex-col gap-6">
        <!-- Activity Feed -->
        <div class="bg-surface border border-border rounded-xl p-5 flex-1">
          <h3 class="text-fg text-base font-bold mb-4">Team activity</h3>
          <div v-if="activityError" class="flex flex-col items-start gap-2 text-sm text-muted">
            Couldn't load the activity.
            <button type="button" class="font-semibold text-accent-fg hover:underline" @click="refreshActivity()">Try again</button>
          </div>
          <div v-else-if="!activity" class="flex flex-col gap-4" aria-hidden="true">
            <div v-for="i in 3" :key="i" class="h-10 animate-pulse rounded-lg bg-surface-2"></div>
          </div>
          <p v-else-if="!activity.length" class="text-sm text-muted">
            Nothing yet. Changes to your projects' tasks and members will show up here.
          </p>
          <ul v-else class="flex flex-col gap-4">
            <ActivityItem v-for="entry in activity" :key="entry.id" :entry="entry" />
          </ul>
        </div>
      </div>
    </div>

    <TaskFormModal
      :open="taskDialog.open"
      :task="taskDialog.task"
      @close="taskDialog.open = false"
      @saved="onTaskChanged"
      @deleted="onTaskChanged"
    />
  </div>
</template>
