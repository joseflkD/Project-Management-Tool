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
  { value: 'all', label: 'Any status', count: projects.value.length },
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
  <div class="page">
    <div class="max-w-[840px] space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="page-title">Projects</h1>
        <p class="text-muted mt-1">Everything you're a member of.</p>
      </div>
      <button class="btn-primary self-start sm:self-auto" @click="showCreate = true">
        New project
      </button>
    </div>

    <div v-if="projects.length > 5" class="flex flex-wrap gap-2">
      <select v-model="filter" aria-label="Status" class="field-input filter">
        <option v-for="tab in tabs" :key="tab.value" :value="tab.value">{{ tab.label }} ({{ tab.count }})</option>
      </select>
      <label class="w-full sm:w-64">
        <span class="sr-only">Search projects</span>
        <input v-model="search" type="search" placeholder="Name or key" class="field-input min-h-11 !py-2" />
      </label>
    </div>

    <!-- Loading -->
    <div v-if="pending && !projects.length" class="space-y-3">
      <div v-for="n in 3" :key="n" class="h-24 animate-pulse rounded-[18px] bg-surface-2"></div>
    </div>

    <!-- Error -->
    <div v-else-if="error" class="flex flex-col items-center gap-3 rounded-xl border border-danger/30 bg-danger/5 p-10 text-center">
      <span class="material-symbols-outlined text-4xl text-danger" aria-hidden="true">cloud_off</span>
      <p class="text-fg font-medium">Couldn't load your projects.</p>
      <button class="btn-secondary" @click="refresh()">Try again</button>
    </div>

    <!-- No projects at all -->
    <div v-else-if="!projects.length">
      <p class="section-title">No projects yet</p>
      <p class="mt-1.5 max-w-xl text-base text-muted">Create your first one to start adding tasks. Projects other people add you to show up here too.</p>
    </div>

    <!-- Nothing matches the filter -->
    <div v-else-if="!visible.length" class="rounded-xl border border-dashed border-border p-10 text-center text-sm text-muted">
      No projects match.
      <button class="text-accent-fg hover:underline" @click="filter = 'all'; search = ''">Clear filters</button>
    </div>

    <ul v-else class="space-y-3">
      <ProjectCard v-for="project in visible" :key="project.id" :project="project" />
    </ul>

    <ProjectFormModal :open="showCreate" @close="showCreate = false" @saved="onCreated" />
    </div>
  </div>
</template>
