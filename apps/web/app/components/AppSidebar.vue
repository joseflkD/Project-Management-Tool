<script setup>
import AppSidebarItem from './AppSidebarItem.vue'

const props = defineProps({
  collapsed:  { type: Boolean, default: false }, // desktop: icons only
  mobileOpen: { type: Boolean, default: false }, // phones: slid in over the page
})
defineEmits(['close'])

// The phone menu always shows labels, even if the desktop sidebar is collapsed
const showLabels = computed(() => props.mobileOpen || !props.collapsed)

const project = {
  name: 'Project Manager',
  version: 'Sprint v2.4',
}

const route = useRoute()

// Open tasks assigned to the user, for the My Tasks badge
const { counts: taskCounts, refresh: refreshTaskCounts } = useMyTaskCounts()
onMounted(refreshTaskCounts)

const navItems = computed(() => [
  { icon: 'grid_view',    label: 'Dashboard', to: '/dashboard' },
  { icon: 'folder_open',  label: 'Projects',  to: '/projects' },
  { icon: 'task_alt',     label: 'My Tasks',  to: '/my-tasks', badge: taskCounts.value?.open || null, badgeLabel: 'open' },
  { icon: 'group',        label: 'Team',      to: '/team' },
  { icon: 'bar_chart',    label: 'Reports',   to: '/reports' },
])
</script>

<template>
  <!--
    Phones: fixed, off-screen until mobileOpen slides it in.
    md and up: part of the page, 16rem wide or 4.5rem when collapsed.
  -->
  <aside
    id="app-sidebar"
    :class="[
      'fixed inset-y-0 left-0 z-40 flex w-64 flex-col justify-between overflow-y-auto border-r border-border bg-surface p-4',
      'transition-[transform,width] duration-300 ease-out',
      'md:static md:z-auto md:translate-x-0',
      props.mobileOpen ? 'translate-x-0 shadow-2xl' : '-translate-x-full',
      props.collapsed ? 'md:w-[4.5rem]' : 'md:w-64',
    ]"
  >
    <!-- Top -->
    <div class="flex flex-col gap-6">
      <!-- Brand (+ close button on phones) -->
      <div class="flex items-center justify-between px-1" :class="!showLabels ? 'md:justify-center' : ''">
        <BrandLogo :size="32" :show-name="showLabels" />
        <button
          type="button"
          class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-fg md:hidden"
          aria-label="Close menu"
          @click="$emit('close')"
        >
          <span class="material-symbols-outlined text-[22px]" aria-hidden="true">close</span>
        </button>
      </div>

      <!-- Current project -->
      <div
        v-if="showLabels"
        class="flex items-center gap-3 rounded-xl border border-border bg-surface-2 px-3 py-2.5"
      >
        <span class="material-symbols-outlined text-[20px] text-accent-fg" aria-hidden="true">view_kanban</span>
        <div class="flex flex-col overflow-hidden">
          <span class="text-sm font-semibold text-fg truncate">{{ project.name }}</span>
          <span class="text-xs text-muted">{{ project.version }}</span>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="flex flex-col gap-1">
        <AppSidebarItem
          v-for="item in navItems"
          :key="item.label"
          :icon="item.icon"
          :label="showLabels ? item.label : ''"
          :active="item.to !== '#' && (route.path === item.to || route.path.startsWith(item.to + '/'))"
          :badge="item.badge"
          :badge-label="item.badgeLabel"
          :to="item.to"
          :is-open="showLabels"
        />
      </nav>
    </div>

    <!-- Bottom -->
    <div class="flex flex-col gap-4 mt-auto">
      <AppSidebarItem icon="settings" :label="showLabels ? 'Settings' : ''" to="/settings" :active="route.path === '/settings'" :is-open="showLabels" />
      <button
        type="button"
        @click="navigateTo({ path: '/projects', query: { new: '1' } })"
        class="flex items-center gap-2 overflow-hidden rounded-lg h-10 bg-accent text-white text-sm font-semibold shadow-lg shadow-accent/25 transition-colors duration-200 hover:bg-accent-hover"
        :class="showLabels ? 'px-4 w-full justify-start' : 'w-10 px-0 justify-center self-center'"
      >
        <span class="material-symbols-outlined text-lg" aria-hidden="true">add</span>
        <span v-if="showLabels" class="truncate">New Project</span>
      </button>
    </div>
  </aside>
</template>
