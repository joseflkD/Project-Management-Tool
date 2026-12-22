<script setup>
definePageMeta({ middleware: 'auth' })
useHead({ title: 'Reports – Tasklane' })

const PERIODS = [
  { days: 7,  label: '7 days',   previous: 'the 7 days before' },
  { days: 30, label: '30 days',  previous: 'the 30 days before' },
  { days: 84, label: '12 weeks', previous: 'the 12 weeks before' },
]

// The filters live in the address, so a report can be bookmarked or shared
const route = useRoute()
const router = useRouter()
const days = computed({
  get: () => PERIODS.find(p => p.days === Number(route.query.days))?.days ?? 30,
  set: v => router.replace({ query: { ...route.query, days: v === 30 ? undefined : v } }),
})
const projectId = computed({
  get: () => (route.query.project ? Number(route.query.project) : ''),
  set: v => router.replace({ query: { ...route.query, project: v || undefined } }),
})
const period = computed(() => PERIODS.find(p => p.days === days.value))

const { data: report, pending, error, refresh } = useFetch('/reports', {
  baseURL: useRuntimeConfig().public.apiBase,
  headers: useApiHeaders(),
  query: computed(() => ({ days: days.value, project: projectId.value || undefined })),
})

// A project that's gone or not yours: fall back to all projects
watch(error, (e) => {
  if (e?.statusCode === 404 && projectId.value) projectId.value = ''
})

// Story points and bugs aren't split by period or project
const { data: stats } = useFetch('/dashboard/stats', { baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders() })

const s = computed(() => report.value?.summary)
const scope = computed(() => {
  const one = report.value?.projects.find(p => p.id === report.value.project_id)
  return one ? `in ${one.name}` : 'across all your projects'
})

function delta(now, before) {
  const d = now - before
  if (!before && !now) return null
  if (d === 0) return { icon: 'trending_flat', text: `Same as ${period.value.previous}` }
  return { icon: d > 0 ? 'trending_up' : 'trending_down', text: `${d > 0 ? '+' : '−'}${Math.abs(d)} vs ${period.value.previous}` }
}

const tiles = computed(() => {
  if (!s.value) return []
  return [
    { label: 'Completed', value: s.value.completed, delta: delta(s.value.completed, s.value.completed_prev) },
    { label: 'Created', value: s.value.created, delta: delta(s.value.created, s.value.created_prev) },
    { label: 'Open now', value: s.value.open, note: s.value.unassigned ? `${s.value.unassigned} unassigned` : 'All assigned' },
    { label: 'Late now', value: s.value.overdue, danger: s.value.overdue > 0, note: s.value.overdue ? 'Open and past their due date' : 'Nothing is late' },
    {
      label: 'Median time to done',
      value: s.value.cycle_days_median === null ? '—' : `${s.value.cycle_days_median} ${s.value.cycle_days_median === 1 ? 'day' : 'days'}`,
      note: s.value.cycle_sample ? `From creation, over ${s.value.cycle_sample} finished ${s.value.cycle_sample === 1 ? 'task' : 'tasks'}` : 'Nothing finished in this period',
    },
  ]
})

// No task was open, made or finished: say so instead of charting zeros
const quiet = computed(() => !!s.value && !s.value.open && !s.value.created && !s.value.completed)

const showFlowTable = ref(false)
const maxPersonDone = computed(() => Math.max(1, ...(report.value?.people ?? []).map(p => p.completed)))
</script>

<template>
  <div class="page space-y-6">
    <div class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
      <div>
        <h1 class="page-title">Reports</h1>
        <p class="text-muted mt-1">
          <template v-if="report">{{ shortDate(report.from) }} – {{ shortDate(report.to) }}, {{ scope }}.</template>
          <template v-else>How work is moving across your projects.</template>
        </p>
      </div>

      <!-- Filters -->
      <div class="flex flex-col sm:flex-row gap-3">
        <div class="segmented self-start" role="group" aria-label="Period">
          <button v-for="p in PERIODS" :key="p.days" type="button" :aria-pressed="days === p.days" @click="days = p.days">{{ p.label }}</button>
        </div>
        <label class="sm:w-56">
          <span class="sr-only">Project</span>
          <select v-model="projectId" class="field-input !py-2">
            <option value="">All projects</option>
            <option v-for="p in report?.projects ?? []" :key="p.id" :value="p.id">{{ p.name }}</option>
          </select>
        </label>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="pending && !report" class="space-y-6">
      <div class="grid grid-cols-2 md:grid-cols-3 2xl:grid-cols-5 gap-4">
        <div v-for="n in 5" :key="n" class="h-28 animate-pulse rounded-xl border border-border bg-surface"></div>
      </div>
      <div class="h-80 animate-pulse rounded-xl border border-border bg-surface"></div>
    </div>

    <!-- Failed -->
    <div v-else-if="error && !report" class="flex flex-col items-center gap-3 rounded-xl border border-danger/30 bg-danger/5 p-10 text-center">
      <span class="material-symbols-outlined text-4xl text-danger" aria-hidden="true">cloud_off</span>
      <p class="text-fg font-medium">Couldn't load the reports.</p>
      <button class="btn-secondary" @click="refresh()">Try again</button>
    </div>

    <!-- No projects yet -->
    <div v-else-if="report && !report.projects.length" class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-border p-10 text-center">
      <span class="material-symbols-outlined text-4xl text-muted" aria-hidden="true">bar_chart</span>
      <p class="text-lg font-semibold text-fg">Nothing to report yet</p>
      <p class="max-w-md text-sm text-muted">Reports cover the projects you're on. Create a project and add some tasks to see them here.</p>
      <NuxtLink to="/projects?new=1" class="btn-primary mt-2">New project</NuxtLink>
    </div>

    <!-- Projects, but no tasks in this period -->
    <div v-else-if="quiet" class="rounded-[18px] bg-soft px-5 py-7 sm:px-7" :aria-busy="pending">
      <p class="section-title">Nothing to report {{ projectId ? 'for this project' : 'yet' }}.</p>
      <p class="mt-2 max-w-xl text-base text-muted">No tasks are open, and none were added or finished in these {{ period.label }}. Once there's work, you'll see here how fast it gets done, where it piles up and who's carrying it.</p>
      <NuxtLink :to="report.projects.length === 1 || projectId ? `/projects/${projectId || report.projects[0].id}` : '/projects'" class="btn-primary mt-6">Add some tasks</NuxtLink>
    </div>

    <div v-else-if="report" :class="['space-y-8 transition-opacity', pending && 'opacity-60']" :aria-busy="pending">
      <!-- Headline numbers -->
      <dl class="grid grid-cols-2 gap-x-8 gap-y-7 border-y border-border py-7 md:grid-cols-3 xl:grid-cols-5">
        <div v-for="t in tiles" :key="t.label">
          <dt class="text-sm text-muted">{{ t.label }}</dt>
          <dd :class="['mt-1 text-[32px] font-semibold leading-none tracking-[-0.02em]', t.danger ? 'text-danger' : 'text-fg']">{{ t.value }}</dd>
          <dd v-if="t.delta" class="mt-2 flex items-center gap-1 text-xs text-muted">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ t.delta.icon }}</span>{{ t.delta.text }}
          </dd>
          <dd v-else-if="t.note" class="mt-2 text-xs text-muted">{{ t.note }}</dd>
        </div>
      </dl>
      <p v-if="stats" class="text-sm text-muted">
        Across all your projects: <b class="font-semibold text-fg">{{ stats.velocity ?? 0 }} story points</b> finished in the last 14 days<template v-if="stats.velocity_change != null"> ({{ stats.velocity_change > 0 ? '+' : '' }}{{ stats.velocity_change }}% on the 14 before)</template>,
        and <b class="font-semibold text-fg">{{ stats.open_bugs ?? 0 }} open {{ stats.open_bugs === 1 ? 'bug' : 'bugs' }}</b><template v-if="stats.critical_bugs">, {{ stats.critical_bugs }} urgent</template>.
      </p>

      <!-- Flow -->
      <section class="border-b border-border pb-8">
        <div class="mb-4 flex flex-wrap items-start justify-between gap-2">
          <div>
            <h2 class="section-title">Created and completed</h2>
            <p class="text-xs text-muted">Tasks per {{ days === 84 ? 'week' : 'day' }}. When created stays above completed, the backlog is growing.</p>
          </div>
          <button type="button" class="text-xs font-medium text-accent-fg hover:underline" :aria-expanded="showFlowTable" @click="showFlowTable = !showFlowTable">
            {{ showFlowTable ? 'Hide table' : 'Show as table' }}
          </button>
        </div>
        <ReportFlowChart :buckets="report.flow" :weekly="days === 84" />
        <div v-if="showFlowTable" class="mt-4 max-h-72 overflow-auto rounded-lg border border-border">
          <table class="w-full text-sm" style="font-variant-numeric: tabular-nums">
            <thead class="sticky top-0 bg-surface-2 text-xs text-muted">
              <tr>
                <th class="px-3 py-2 text-left font-medium">{{ days === 84 ? 'Week' : 'Day' }}</th>
                <th class="px-3 py-2 text-right font-medium">Completed</th>
                <th class="px-3 py-2 text-right font-medium">Created</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="b in [...report.flow].reverse()" :key="b.from">
                <td class="px-3 py-1.5 text-fg">{{ b.from === b.to ? shortDate(b.from) : `${shortDate(b.from)} – ${shortDate(b.to)}` }}</td>
                <td class="px-3 py-1.5 text-right text-fg">{{ b.completed }}</td>
                <td class="px-3 py-1.5 text-right text-fg">{{ b.created }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Open work -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <section class="border-b border-border pb-8">
          <h2 class="section-title">Open work by status</h2>
          <p class="mb-4 text-xs text-muted">Everything not done yet, right now.</p>
          <ReportBars :rows="report.open_by_status" />
        </section>
        <section class="border-b border-border pb-8">
          <h2 class="section-title">Open work by priority</h2>
          <p class="mb-4 text-xs text-muted">Everything not done yet, right now.</p>
          <ReportBars :rows="report.open_by_priority" />
        </section>
      </div>

      <!-- People -->
      <section class="border-b border-border pb-8">
        <div class="pb-3">
          <h2 class="section-title">People</h2>
          <p class="text-xs text-muted">Tasks they finished in the last {{ period.label }}, and what they have open now.</p>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[32rem] text-sm" style="font-variant-numeric: tabular-nums">
            <thead class="border-b border-border text-xs text-muted">
              <tr>
                <th class="px-2 py-2 text-left font-medium">Person</th>
                <th class="px-3 py-2 text-left font-medium">Completed</th>
                <th class="px-3 py-2 text-right font-medium">Open</th>
                <th class="px-2 py-2 text-right font-medium">Late</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="p in report.people" :key="p.id">
                <td class="px-2 py-2.5">
                  <span class="flex items-center gap-2.5">
                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold text-fg">{{ initials(p.name) }}</span>
                    <span class="truncate text-fg">{{ p.name }}</span>
                  </span>
                </td>
                <td class="px-3 py-2.5">
                  <span class="flex items-center gap-2">
                    <span class="w-6 text-right font-semibold text-fg">{{ p.completed }}</span>
                    <span class="h-2 w-28 rounded-sm bg-surface-2">
                      <span v-if="p.completed" class="block h-full rounded-r" :style="{ width: `${(p.completed / maxPersonDone) * 100}%`, minWidth: '4px', background: 'rgb(var(--chart-1))' }"></span>
                    </span>
                  </span>
                </td>
                <td class="px-3 py-2.5 text-right text-fg">{{ p.open }}</td>
                <td :class="['px-2 py-2.5 text-right', p.overdue ? 'font-semibold text-danger' : 'text-muted']">{{ p.overdue }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-if="s.unassigned" class="px-2 pt-3 text-xs text-muted">
          {{ s.unassigned }} open {{ s.unassigned === 1 ? 'task has' : 'tasks have' }} no assignee.
        </p>
      </section>

      <!-- Projects (only when looking at all of them) -->
      <section v-if="!report.project_id && report.by_project.length > 1">
        <div class="pb-3">
          <h2 class="section-title">Projects</h2>
          <p class="text-xs text-muted">Completed is for the last {{ period.label }}; the rest is now.</p>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[36rem] text-sm" style="font-variant-numeric: tabular-nums">
            <thead class="border-b border-border text-xs text-muted">
              <tr>
                <th class="px-2 py-2 text-left font-medium">Project</th>
                <th class="px-3 py-2 text-right font-medium">Completed</th>
                <th class="px-3 py-2 text-right font-medium">Open</th>
                <th class="px-3 py-2 text-right font-medium">Late</th>
                <th class="px-2 py-2 text-left font-medium">Progress</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-border">
              <tr v-for="p in report.by_project" :key="p.id" :class="laneClass(p.color)">
                <td class="px-2 py-2.5">
                  <NuxtLink :to="`/projects/${p.id}`" class="font-medium text-fg hover:underline">
                    <ProjectKey :project="p" class="mr-1.5" />{{ p.name }}
                  </NuxtLink>
                  <span v-if="p.status_label !== 'Active'" class="ml-2 text-xs text-muted">{{ p.status_label }}</span>
                </td>
                <td class="px-3 py-2.5 text-right text-fg">{{ p.completed }}</td>
                <td class="px-3 py-2.5 text-right text-fg">{{ p.open }}</td>
                <td :class="['px-3 py-2.5 text-right', p.overdue ? 'font-semibold text-danger' : 'text-muted']">{{ p.overdue }}</td>
                <td class="px-2 py-2.5">
                  <span class="flex items-center gap-2" :title="`${p.total - p.open} of ${p.total} tasks done`">
                    <span class="h-2 w-28 rounded-sm bg-surface-2">
                      <span v-if="p.progress" class="block h-full rounded-r" :style="{ width: `${p.progress}%`, minWidth: '4px', background: 'rgb(var(--lane-strong))' }"></span>
                    </span>
                    <span class="w-10 text-right text-fg">{{ p.progress }}%</span>
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>
</template>
