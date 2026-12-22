<script setup>
definePageMeta({ middleware: 'auth' })
useHead({ title: 'Projects – Tasklane' })

const route = useRoute()
const router = useRouter()

const { data: projects, pending, error, refresh } = useFetch('/projects', {
  baseURL: useRuntimeConfig().public.apiBase,
  headers: useApiHeaders(),
  default: () => [],
})

// Status filter tabs, with counts
const filter = ref('all')
const tabs = computed(() => [
  { value: 'all', label: 'All', count: projects.value.length },
  ...PROJECT_STATUSES.map(s => ({ value: s.value, label: s.label, count: projects.value.filter(p => p.status === s.value).length })),
])
const search = ref('')
const visible = computed(() => {
  const q = search.value.trim().toLowerCase()
  return projects.value.filter(p =>
    (filter.value === 'all' || p.status === filter.value)
    && (!q || p.name.toLowerCase().includes(q) || p.key.toLowerCase().includes(q)),
  )
})

// One or two projects: taller lanes, and nothing to filter
const few = computed(() => projects.value.length > 0 && projects.value.length < 3)

// "New project" dialog; ?new=1 (from Home) opens it
const showCreate = ref(false)
watch(() => route.query.new, (v) => {
  if (v) {
    showCreate.value = true
    router.replace({ query: { ...route.query, new: undefined } })
  }
}, { immediate: true })

async function onCreated(project) {
  showCreate.value = false
  await navigateTo(`/projects/${project.id}`)
}
</script>

<template>
  <div class="page space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="page-title">Projects</h1>
        <p class="text-muted mt-1">Everything you're a member of. The fuller the lane, the closer to done.</p>
      </div>
      <button class="btn-primary !py-2.5 self-start sm:self-auto" @click="showCreate = true">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
        New project
      </button>
    </div>

    <div v-if="!few" class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <div class="flex gap-1 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden -mx-1 px-1" role="tablist" aria-label="Filter by status">
        <button
          v-for="tab in tabs"
          :key="tab.value"
          role="tab"
          :aria-selected="filter === tab.value"
          :class="[
            'flex shrink-0 min-h-11 items-center gap-2 rounded-full px-4 text-sm font-semibold transition-colors',
            filter === tab.value ? 'bg-accent text-bg' : 'text-fg hover:bg-surface-2',
          ]"
          @click="filter = tab.value"
        >
          {{ tab.label }}
          <span class="text-xs font-normal tabular-nums">{{ tab.count }}</span>
        </button>
      </div>
      <label class="relative block lg:w-64">
        <span class="sr-only">Search projects</span>
        <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[18px] text-muted" aria-hidden="true">search</span>
        <input v-model="search" type="search" placeholder="Search by name or key" class="field-input !py-2 pl-10" />
      </label>
    </div>

    <!-- Loading -->
    <div v-if="pending && !projects.length" class="-mx-4 flex flex-col gap-[3px] sm:-mx-8">
      <div v-for="n in 3" :key="n" class="h-28 animate-pulse bg-surface-2"></div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="flex flex-col items-center gap-3 rounded-xl border border-danger/30 bg-danger/5 p-10 text-center">
      <span class="material-symbols-outlined text-4xl text-danger" aria-hidden="true">cloud_off</span>
      <p class="text-fg font-medium">Couldn't load your projects.</p>
      <button class="btn-secondary" @click="refresh()">Try again</button>
    </div>

    <!-- No projects at all -->
    <div v-else-if="!projects.length" class="flex flex-col items-center gap-3 rounded-xl border border-dashed border-border p-12 text-center">
      <span class="flex size-14 items-center justify-center rounded-2xl bg-accent/10 text-accent-fg">
        <span class="material-symbols-outlined text-3xl" aria-hidden="true">rocket_launch</span>
      </span>
      <p class="text-lg font-semibold text-fg">No projects yet</p>
      <p class="max-w-sm text-sm text-muted">Create your first project to start tracking tasks. Projects others add you to show up here too.</p>
      <button class="btn-primary !py-2.5 mt-2" @click="showCreate = true">
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">add</span>
        Create a project
      </button>
    </div>

    <!-- Nothing matches the filter -->
    <div v-else-if="!visible.length" class="rounded-xl border border-dashed border-border p-10 text-center text-sm text-muted">
      No projects match.
      <button class="text-accent-fg hover:underline" @click="filter = 'all'; search = ''">Clear filters</button>
    </div>

    <ul v-else class="-mx-4 flex flex-col gap-[3px] sm:-mx-8">
      <ProjectCard v-for="project in visible" :key="project.id" :project="project" :tall="few" />
      <li v-if="few"><NewProjectLane /></li>
    </ul>

    <ProjectFormModal :open="showCreate" @close="showCreate = false" @saved="onCreated" />
  </div>
</template>
