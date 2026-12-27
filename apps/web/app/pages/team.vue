<script setup>
definePageMeta({ middleware: 'auth' })
useHead({ title: 'Team – Tasklane' })

const { data: people, pending, error, refresh } = useFetch('/team', {
  baseURL: useRuntimeConfig().public.apiBase,
  headers: useApiHeaders(),
  default: () => [],
})

// Filters
const search = ref('')
const projectId = ref('')
const projects = computed(() => {
  const byId = new Map()
  for (const p of people.value) for (const pr of p.projects) byId.set(pr.id, pr)
  return [...byId.values()].sort((a, b) => a.name.localeCompare(b.name))
})
const visible = computed(() => {
  const q = search.value.trim().toLowerCase()
  return people.value
    .filter(p =>
      (!projectId.value || p.projects.some(pr => pr.id === Number(projectId.value)))
      && (!q || p.name.toLowerCase().includes(q) || p.email.toLowerCase().includes(q)))
    .sort((a, b) => Number(b.is_me) - Number(a.is_me)) // you first, then A–Z as the API sends them
})
const others = computed(() => people.value.filter(p => !p.is_me))

const totals = computed(() => ({
  open: people.value.reduce((n, p) => n + p.open_tasks, 0),
  overdue: people.value.reduce((n, p) => n + p.overdue_tasks, 0),
}))

// Someone's open tasks, and opening one of them
// The tasks dialog hides while a task is open, and reloads when it shows again
const tasksFor = ref(null)
const taskDialog = reactive({ open: false, task: null })
function openTask(task) {
  // The dialog is for changing it; viewers get it on its project's page
  if (!canEditTask(task)) return navigateTo(`/projects/${task.project.id}?task=${task.id}`)
  Object.assign(taskDialog, { open: true, task })
}
async function onTaskChanged() {
  taskDialog.open = false
  await refresh() // the counts
}
</script>

<template>
  <div class="page space-y-6">
    <div>
      <h1 class="page-title">Team</h1>
      <p class="text-muted mt-1">
        People you share projects with.
        <template v-if="people.length">
          {{ totals.open }} open {{ totals.open === 1 ? 'task' : 'tasks' }} between you<span v-if="totals.overdue" class="text-danger font-medium">, {{ totals.overdue }} late</span>.
        </template>
      </p>
    </div>

    <div v-if="people.length > 5" class="flex flex-col sm:flex-row gap-3">
      <label class="relative block sm:w-72">
        <span class="sr-only">Search people</span>
        <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-muted" aria-hidden="true">search</span>
        <input v-model="search" type="search" placeholder="Search by name or email" class="field-input !py-2 pl-10" />
      </label>
      <label class="sm:w-56">
        <span class="sr-only">Project</span>
        <select v-model="projectId" class="field-input !py-2">
          <option value="">All projects</option>
          <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
        </select>
      </label>
    </div>

    <!-- Loading -->
    <div v-if="pending && !people.length" class="space-y-3">
      <div v-for="n in 3" :key="n" class="h-20 animate-pulse rounded-xl bg-surface-2"></div>
    </div>

    <!-- Failed -->
    <div v-else-if="error" class="flex flex-col items-center gap-3 rounded-xl border border-danger/30 bg-danger/5 p-10 text-center">
      <span class="material-symbols-outlined text-4xl text-danger" aria-hidden="true">cloud_off</span>
      <p class="text-fg font-medium">Couldn't load your team.</p>
      <button class="btn-secondary" @click="refresh()">Try again</button>
    </div>

    <template v-else>
      <!-- Just you so far -->
      <div v-if="!others.length" class="card">
        <p class="section-title">It's just you so far.</p>
        <p class="mt-2 max-w-xl text-base text-muted">Add people to a project by email, and see here what each of them has on their plate. They need a Tasklane account first.</p>
        <div class="mt-5 flex flex-wrap gap-2">
          <NuxtLink v-for="(p, i) in projects.slice(0, 3)" :key="p.id" :to="`/projects/${p.id}?team=1`" :class="i ? 'btn-secondary' : 'btn-primary'">Add people to {{ p.name }}</NuxtLink>
          <NuxtLink v-if="!projects.length" to="/projects?new=1" class="btn-primary">Create a project</NuxtLink>
        </div>
      </div>

      <div v-if="people.length && !visible.length" class="rounded-xl border border-dashed border-border p-10 text-center text-sm text-muted">
        No one matches.
        <button class="text-accent-fg hover:underline" @click="search = ''; projectId = ''">Clear filters</button>
      </div>

      <ul v-if="visible.length" class="card divide-y divide-border !py-0">
        <li v-for="p in visible" :key="p.id" class="flex flex-col gap-4 py-5 lg:flex-row lg:items-center lg:gap-8">
          <div class="flex min-w-0 items-center gap-4 lg:w-80 lg:shrink-0">
            <span :class="['flex size-11 shrink-0 items-center justify-center rounded-full text-sm font-semibold', p.is_me ? 'bg-soft text-accent-fg' : 'bg-surface-2 text-fg']" aria-hidden="true">{{ initials(p.name) }}</span>
            <div class="min-w-0">
              <h2 class="truncate text-lg font-[650] leading-tight text-fg">{{ p.name }}<span v-if="p.is_me" class="font-normal text-muted"> (you)</span></h2>
              <p v-if="!p.active" class="text-sm text-fg">Deactivated</p>
              <a :href="`mailto:${p.email}`" class="block truncate text-sm text-muted hover:text-fg hover:underline">{{ p.email }}</a>
            </div>
          </div>

          <ul class="flex min-w-0 flex-1 flex-wrap gap-1.5" aria-label="Projects">
            <li v-for="pr in p.projects" :key="pr.id" class="max-w-full">
              <NuxtLink :to="`/projects/${pr.id}`" :class="['flex min-h-9 items-center truncate rounded-lg bg-lane-soft px-3 text-sm font-medium text-fg hover:underline', laneClass(pr.color)]">
                {{ pr.name }}<span v-if="pr.role !== 'member'" class="ml-1 font-normal">{{ pr.role }}</span>
              </NuxtLink>
            </li>
          </ul>

          <dl class="flex shrink-0 gap-8 text-sm">
            <div class="w-14"><dt class="text-muted">Open</dt><dd class="text-lg font-semibold tabular-nums text-fg">{{ p.open_tasks }}</dd></div>
            <div class="w-14"><dt class="text-muted">Late</dt><dd :class="['text-lg font-semibold tabular-nums', p.overdue_tasks ? 'text-danger' : 'text-fg']">{{ p.overdue_tasks }}</dd></div>
            <div class="w-28"><dt class="text-muted">Done, 14 days</dt><dd class="text-lg font-semibold tabular-nums text-fg">{{ p.done_recently }}</dd></div>
          </dl>
          <button type="button" class="btn-secondary shrink-0 self-start lg:w-44 lg:self-auto" :disabled="!p.open_tasks" @click="tasksFor = p">
            {{ p.open_tasks ? `See ${p.open_tasks} open` : 'No open tasks' }}<span class="sr-only"> for {{ p.name }}</span>
          </button>
        </li>
      </ul>
    </template>

    <TeamMemberTasksModal
      :open="!!tasksFor && !taskDialog.open"
      :person="tasksFor"
      @close="tasksFor = null"
      @open="openTask"
    />
    <TaskFormModal
      :open="taskDialog.open"
      :task="taskDialog.task"
      @close="taskDialog.open = false"
      @saved="onTaskChanged"
      @deleted="onTaskChanged"
    />
  </div>
</template>
