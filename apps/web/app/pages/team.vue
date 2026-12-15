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
  Object.assign(taskDialog, { open: true, task })
}
async function onTaskChanged() {
  taskDialog.open = false
  await refresh() // the counts
}
</script>

<template>
  <div class="p-6 lg:px-10 space-y-6">
    <div>
      <h1 class="text-3xl font-bold text-fg tracking-tight">Team</h1>
      <p class="text-muted mt-1">
        People you share projects with.
        <template v-if="people.length">
          {{ totals.open }} open {{ totals.open === 1 ? 'task' : 'tasks' }} between you<span v-if="totals.overdue" class="text-danger font-medium">, {{ totals.overdue }} overdue</span>.
        </template>
      </p>
    </div>

    <div v-if="people.length > 1" class="flex flex-col sm:flex-row gap-3">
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
    <div v-if="pending && !people.length" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
      <div v-for="n in 3" :key="n" class="h-48 animate-pulse rounded-xl border border-border bg-surface"></div>
    </div>

    <!-- Failed -->
    <div v-else-if="error" class="flex flex-col items-center gap-3 rounded-xl border border-danger/30 bg-danger/5 p-10 text-center">
      <span class="material-symbols-outlined text-4xl text-danger" aria-hidden="true">cloud_off</span>
      <p class="text-fg font-medium">Couldn't load your team.</p>
      <button class="btn-secondary" @click="refresh()">Try again</button>
    </div>

    <template v-else>
      <!-- Just you so far -->
      <div v-if="!others.length" class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-border p-10 text-center">
        <span class="flex size-14 items-center justify-center rounded-2xl bg-accent/10 text-accent-fg">
          <span class="material-symbols-outlined text-3xl" aria-hidden="true">group_add</span>
        </span>
        <p class="text-lg font-semibold text-fg">It's just you so far</p>
        <p class="max-w-md text-sm text-muted">
          Open a project and use <span class="text-fg font-medium">Manage</span> on its Members card to add people by email. They need a Tasklane account first.
        </p>
        <NuxtLink to="/projects" class="btn-secondary mt-2">Go to projects</NuxtLink>
      </div>

      <div v-if="people.length && !visible.length" class="rounded-xl border border-dashed border-border p-10 text-center text-sm text-muted">
        No one matches.
        <button class="text-accent-fg hover:underline" @click="search = ''; projectId = ''">Clear filters</button>
      </div>

      <div v-if="visible.length" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <article v-for="p in visible" :key="p.id" class="flex flex-col gap-4 rounded-xl border border-border bg-surface p-5">
          <div class="flex items-center gap-3 min-w-0">
            <span :class="['flex size-11 shrink-0 items-center justify-center rounded-full text-sm font-semibold', p.is_me ? 'bg-accent text-white' : 'bg-surface-2 text-fg']">{{ initials(p.name) }}</span>
            <div class="min-w-0">
              <h2 class="truncate font-semibold text-fg">{{ p.name }}<span v-if="p.is_me" class="font-normal text-muted"> (you)</span></h2>
              <a :href="`mailto:${p.email}`" class="block truncate text-xs text-muted hover:text-fg hover:underline">{{ p.email }}</a>
            </div>
          </div>

          <dl class="grid grid-cols-3 gap-2 text-center">
            <div class="rounded-lg bg-surface-2/60 px-2 py-2">
              <dt class="text-[11px] text-muted">Open</dt>
              <dd class="text-lg font-bold text-fg">{{ p.open_tasks }}</dd>
            </div>
            <div class="rounded-lg bg-surface-2/60 px-2 py-2">
              <dt class="text-[11px] text-muted">Overdue</dt>
              <dd :class="['text-lg font-bold', p.overdue_tasks ? 'text-danger' : 'text-fg']">{{ p.overdue_tasks }}</dd>
            </div>
            <div class="rounded-lg bg-surface-2/60 px-2 py-2" title="Completed in the last 14 days">
              <dt class="text-[11px] text-muted">Done · 14d</dt>
              <dd class="text-lg font-bold text-success">{{ p.done_recently }}</dd>
            </div>
          </dl>

          <div class="flex flex-wrap gap-1.5">
            <NuxtLink
              v-for="pr in p.projects"
              :key="pr.id"
              :to="`/projects/${pr.id}`"
              :title="`${pr.name}${pr.role === 'owner' ? ' (owner)' : ''}`"
              :class="[
                'rounded-md border px-2 py-0.5 text-[11px] font-semibold transition-colors hover:border-accent/50',
                pr.role === 'owner' ? 'border-accent/30 bg-accent/10 text-accent-fg' : 'border-border bg-surface-2 text-muted hover:text-fg',
              ]"
            >
              <span class="font-mono">{{ pr.key }}</span> {{ pr.name }}<span v-if="pr.role === 'owner'" class="sr-only"> (owner)</span>
            </NuxtLink>
          </div>

          <button
            type="button"
            class="btn-secondary mt-auto justify-center"
            :disabled="!p.open_tasks"
            @click="tasksFor = p"
          >
            {{ p.open_tasks ? `View ${p.open_tasks} open ${p.open_tasks === 1 ? 'task' : 'tasks'}` : 'No open tasks' }}
          </button>
        </article>
      </div>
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
