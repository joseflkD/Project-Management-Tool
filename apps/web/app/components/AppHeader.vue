<!--
  The side menu on wide screens (lg): search, the main pages and your
  projects. Below that it's a bar along the top, and AppBottomNav has the
  pages. @new-task opens the dialog; on wide screens each page has its own
  New task button.
-->
<script setup>
const emit = defineEmits(['new-task'])
const { refresh: refreshTaskCounts } = useMyTaskCounts()
const nav = useMainNav()
onMounted(refreshTaskCounts)

const route = useRoute()
// A project's page has its own New task button, which adds to that project
const projectId = computed(() => Number(route.path.match(/^\/projects\/(\d+)/)?.[1]) || null)

// Your projects under way. Reloads when you come and go from a project, so
// new, left and deleted ones are right.
const { data: projects, refresh } = useFetch('/projects', {
  key: 'nav-projects',
  baseURL: useRuntimeConfig().public.apiBase,
  headers: useApiHeaders(),
  default: () => [],
})
watch(projectId, () => refresh())
const current = computed(() => projects.value.filter(p => ['active', 'on_hold'].includes(p.status)))
const pages = to => nav.value.find(i => i.to === to)

const linkClass = active => [
  'flex min-h-10 items-center gap-2.5 rounded-[10px] px-3 text-base text-fg transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg',
  active ? 'font-semibold' : 'hover:bg-fg/5',
]
</script>

<template>
  <header class="relative z-30 flex h-16 shrink-0 items-center gap-2 border-b border-border px-4 sm:px-8 lg:h-dvh lg:w-60 lg:flex-col lg:items-stretch lg:gap-0 lg:border-b-0 lg:bg-side lg:px-4 lg:pb-4 lg:pt-5">
    <NuxtLink to="/dashboard" aria-label="Tasklane home" class="mr-auto rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg lg:mb-4 lg:mr-0 lg:self-start lg:px-3 lg:py-1">
      <BrandLogo />
    </NuxtLink>

    <GlobalSearch />

    <div class="custom-scrollbar -mx-1 mt-3 hidden min-h-0 flex-1 overflow-y-auto px-1 py-1 lg:block">
      <nav aria-label="Main">
        <NuxtLink
          v-for="item in ['/dashboard', '/my-tasks'].map(pages)" :key="item.to" :to="item.to"
          :aria-current="item.active ? 'page' : undefined"
          :class="[linkClass(item.active), item.active && 'bg-soft']"
        >
          {{ item.label }}
          <template v-if="item.badge">
            <span class="ml-auto text-sm font-normal tabular-nums text-muted" aria-hidden="true">{{ item.badge }}</span>
            <span class="sr-only">, {{ item.badge }} open</span>
          </template>
        </NuxtLink>
      </nav>

      <nav aria-label="Projects" class="mt-5">
        <NuxtLink
          to="/projects" :aria-current="route.path === '/projects' ? 'page' : undefined"
          :class="[linkClass(route.path === '/projects'), route.path === '/projects' && 'bg-soft']"
        >Projects</NuxtLink>
        <NuxtLink
          v-for="p in current" :key="p.id" :to="`/projects/${p.id}`"
          :aria-current="projectId === p.id ? 'page' : undefined"
          :class="[linkClass(projectId === p.id), laneClass(p.color), projectId === p.id && 'bg-lane-soft']"
        >
          <span class="size-[9px] shrink-0 rounded-full bg-lane-strong" aria-hidden="true"></span>
          <span class="truncate" :title="p.name">{{ p.name }}</span>
        </NuxtLink>
        <NuxtLink to="/projects?new=1" :class="[linkClass(false), '!text-muted hover:!text-fg']">
          <span class="material-symbols-outlined -ml-1 -mr-1 text-[18px]" aria-hidden="true">add</span>New project
        </NuxtLink>
      </nav>

      <nav aria-label="More" class="mt-5">
        <NuxtLink
          v-for="item in ['/team', '/reports'].map(pages)" :key="item.to" :to="item.to"
          :aria-current="item.active ? 'page' : undefined"
          :class="[linkClass(item.active), item.active && 'bg-soft']"
        >{{ item.label }}</NuxtLink>
      </nav>
    </div>

    <button v-if="!projectId" type="button" class="btn-primary w-11 shrink-0 !px-0 lg:hidden" aria-label="New task" @click="emit('new-task')">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
    </button>
    <AccountMenu />
  </header>
</template>
