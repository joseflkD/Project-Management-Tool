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
  if (hour >= 5 && hour < 12) return 'Good Morning'
  if (hour >= 12 && hour < 17) return 'Good Afternoon'
  if (hour >= 17 && hour < 21) return 'Good Evening'
  return 'Good Night'
})

const userName = computed(() => user.value?.name?.split(' ')[0] || 'there')

// Burndown chart data (can come from stats later)
const burnDownData = [
  { day: 1, value: 42 }, { day: 2, value: 36 }, { day: 3, value: 30 },
  { day: 4, value: 25 }, { day: 5, value: 20 }, { day: 6, value: 12 },
  { day: 7, value: 8 },  { day: 8, value: 4 },  { day: 9, value: 2 }, { day: 10, value: 0 },
]
const maxX = 100
const maxY = 50
const stepX = maxX / (burnDownData.length - 1)

const chartPath = computed(() => {
  let path = `M0 ${maxY - burnDownData[0].value}`
  for (let i = 1; i < burnDownData.length; i++) {
    path += ` L${stepX * i} ${maxY - burnDownData[i].value}`
  }
  return path
})
const idealPath = computed(() => {
  return `M0 ${maxY - burnDownData[0].value} L${maxX} ${maxY - burnDownData[burnDownData.length - 1].value}`
})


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
    { column: 'To Do',       key: 'todo',        tone: 'muted' },
    { column: 'In Progress', key: 'in_progress', tone: 'accent' },
    { column: 'Review',      key: 'review',      tone: 'warning' },
  ]
  return cols.map(col => ({
    ...col,
    tasks: tasks.filter(t => t.status === col.key),
    count: tasks.filter(t => t.status === col.key).length,
  }))
})


// Stats fallback
const kpiCards = computed(() => [
  { label: 'Sprint Velocity', value: stats.value?.velocity ?? '–', unit: 'pts', change: stats.value?.velocity_change ?? null, icon: 'speed', tone: (stats.value?.velocity_change ?? 0) < 0 ? 'danger' : 'success' },
  { label: 'Open Bugs', value: stats.value?.open_bugs ?? '–', sub: stats.value?.critical_bugs ? `${stats.value.critical_bugs} Critical` : '–', icon: 'bug_report', tone: 'danger' },
  { label: 'Active Projects', value: stats.value?.active_projects ?? '–', sub: 'All on track', icon: 'rocket_launch', tone: 'accent' },
])

const taskDistribution = computed(() => [
  { label: 'To Do',   pct: stats.value?.todo_pct ?? 35, count: stats.value?.todo ?? 8,         tone: 'muted' },
  { label: 'In Prog', pct: stats.value?.prog_pct ?? 55, count: stats.value?.in_progress ?? 12, tone: 'accent' },
  { label: 'Review',  pct: stats.value?.rev_pct ?? 15,  count: stats.value?.review ?? 3,       tone: 'warning' },
  { label: 'Done',    pct: stats.value?.done_pct ?? 45, count: stats.value?.done ?? 14,        tone: 'success' },
])

// The API sends deadline colours as red / yellow / blue
const deadlineTone = { red: 'danger', yellow: 'warning', blue: 'accent' }

const deadlinesData = computed(() => stats.value?.deadlines || [
  { title: 'Beta Release', date: 'Mar 24, 2026', priority: 'HIGH', color: 'red' },
  { title: 'Client Demo', date: 'Feb 26, 2026', priority: 'MED', color: 'yellow' },
  { title: 'Design Review', date: 'Jan 28, 2026', priority: 'LOW', color: 'blue' },
])
</script>

<template>
  <div class="p-6 lg:px-10 space-y-8">
    <!-- Greeting & Action -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end gap-4">
      <div>
        <h1 class="text-3xl font-bold text-fg tracking-tight">{{ greeting }}, {{ userName }}</h1>
        <p class="text-muted mt-1">Here is the latest update on your active sprints.</p>
      </div>
      <button type="button" @click="Object.assign(taskDialog, { open: true, task: null })" class="flex items-center gap-2 px-4 py-2.5 bg-accent hover:bg-accent-hover text-white text-sm font-semibold rounded-lg shadow-lg shadow-accent/25 transition-all active:scale-95">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
        Create New Task
      </button>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
      <div v-for="card in kpiCards" :key="card.label"
        class="bg-surface rounded-xl p-5 border border-border flex flex-col gap-1 relative overflow-hidden group">
        <div class="absolute right-0 top-0 p-4 opacity-25 group-hover:opacity-15 transition-opacity">
          <span :class="['material-symbols-outlined !text-7xl', toneClasses[card.tone].text]" aria-hidden="true">{{ card.icon }}</span>
        </div>
        <p class="text-muted text-sm font-medium">{{ card.label }}</p>
        <div class="flex items-end gap-3 mt-1">
          <p class="text-fg text-3xl font-bold">{{ card.value }}{{ card.unit ? ' ' + card.unit : '' }}</p>
          <span v-if="card.change" :class="['flex items-center text-xs font-semibold px-2 py-1 rounded-md mb-1 border', toneClasses[card.tone].soft]">
            <span class="material-symbols-outlined text-[14px] mr-1" aria-hidden="true">{{ card.change > 0 ? 'trending_up' : 'trending_down' }}</span>{{ card.change > 0 ? '+' : '' }}{{ card.change }}%
          </span>
          <span v-else-if="card.sub" :class="['text-sm font-medium mb-1', toneClasses[card.tone].text]">{{ card.sub }}</span>
        </div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <!-- Burn Down -->
      <div class="bg-surface rounded-xl border border-border p-6 flex flex-col justify-between">
        <div class="flex justify-between items-start mb-4">
          <div>
            <h3 class="text-fg font-semibold text-lg">Sprint Burn-down</h3>
            <p class="text-muted text-sm">85% Completed</p>
          </div>
        </div>
        <div class="relative h-48 w-full mt-2">
          <svg class="w-full h-full overflow-visible" preserveAspectRatio="none" viewBox="0 0 100 50">
            <line class="stroke-border" stroke-width="0.5" x1="0" x2="100" y1="0" y2="0"></line>
            <line class="stroke-border" stroke-width="0.5" x1="0" x2="100" y1="25" y2="25"></line>
            <line class="stroke-border" stroke-width="0.5" x1="0" x2="100" y1="50" y2="50"></line>
            <path :d="idealPath" fill="none" class="stroke-muted" stroke-dasharray="2,2" stroke-width="1"></path>
            <path :d="chartPath" fill="none" class="stroke-accent-fg" stroke-linecap="round" stroke-width="2"></path>
            <defs>
              <linearGradient id="chartGradient" x1="0" x2="0" y1="0" y2="1">
                <stop offset="0%" stop-color="rgb(var(--accent))" stop-opacity="0.25"></stop>
                <stop offset="100%" stop-color="rgb(var(--accent))" stop-opacity="0"></stop>
              </linearGradient>
            </defs>
            <path :d="chartPath + ' L100 50 L0 50 Z'" fill="url(#chartGradient)"></path>
          </svg>
        </div>
        <div class="flex justify-between text-xs text-muted font-medium mt-4 pt-4 border-t border-border">
          <span v-for="point in burnDownData" :key="point.day" class="whitespace-nowrap">{{ point.day === 1 ? 'Day 1' : point.day }}</span>
        </div>
      </div>

      <!-- Task Distribution -->
      <div class="bg-surface rounded-xl border border-border p-6">
        <div class="flex justify-between items-start mb-6">
          <div>
            <h3 class="text-fg font-semibold text-lg">Task Distribution</h3>
            <p class="text-muted text-sm">{{ openTaskCount }} open {{ openTaskCount === 1 ? 'task' : 'tasks' }}</p>
          </div>
        </div>
        <div class="space-y-5">
          <div v-for="item in taskDistribution" :key="item.label" class="grid grid-cols-[80px_1fr_40px] items-center gap-4">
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
          <h3 class="text-fg text-lg font-bold">My Active Tasks</h3>
          <NuxtLink class="text-accent-fg text-sm font-semibold hover:underline" to="/my-tasks">View all</NuxtLink>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 h-full">
          <div v-for="column in kanbanColumns" :key="column.column" class="flex flex-col gap-3 rounded-xl bg-surface-2/60 p-3">
            <div class="flex items-center justify-between px-1">
              <span :class="['flex items-center gap-2 text-xs font-bold uppercase tracking-wider', toneClasses[column.tone].text]">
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
          <h3 class="text-fg text-base font-bold mb-4">Team Activity</h3>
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

        <!-- Deadlines -->
        <div class="bg-surface border border-border rounded-xl p-5">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-fg text-base font-bold">Deadlines</h3>
            <span class="text-xs text-muted">Next 7 days</span>
          </div>
          <div class="flex flex-col gap-1">
            <div v-for="(deadline, idx) in deadlinesData" :key="idx"
              class="flex items-center justify-between p-2 hover:bg-surface-2 rounded-lg transition-colors cursor-pointer group">
              <div class="flex flex-col">
                <span class="text-sm font-medium text-fg group-hover:text-accent-fg transition-colors">{{ deadline.title }}</span>
                <span class="text-xs text-muted">{{ deadline.date }}</span>
              </div>
              <span :class="['px-2 py-1 rounded text-[11px] font-bold border', toneClasses[deadlineTone[deadline.color] ?? 'accent'].soft]">
                {{ deadline.priority }}
              </span>
            </div>
          </div>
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
