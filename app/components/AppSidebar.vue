<script setup>
import AppSidebarItem from './AppSidebarItem.vue'

const props = defineProps({
  isOpen: { type: Boolean, default: true }
})

const project = {
  name: 'Project Manager',
  version: 'Sprint v2.4',
}

const navItems = [
  { icon: 'grid_view',    label: 'Dashboard', to: '/dashboard', active: true },
  { icon: 'folder_open',  label: 'Projects',  to: '#' },
  { icon: 'task_alt',     label: 'My Tasks',  to: '#', badge: 4 },
  { icon: 'group',        label: 'Team',      to: '#' },
  { icon: 'bar_chart',    label: 'Reports',   to: '#' },
]
</script>

<template>
  <aside :class="[
    'flex flex-col justify-between border-r border-border bg-surface p-4 transition-all duration-300',
    props.isOpen ? 'w-64' : 'w-[4.5rem]'
  ]">
    <!-- Top -->
    <div class="flex flex-col gap-6">
      <!-- Brand -->
      <div class="flex items-center px-1" :class="!props.isOpen ? 'justify-center' : ''">
        <BrandLogo :size="32" :show-name="props.isOpen" />
      </div>

      <!-- Current project -->
      <div
        v-if="props.isOpen"
        class="flex items-center gap-3 rounded-xl border border-border bg-surface-2 px-3 py-2.5"
      >
        <span class="material-symbols-outlined text-[20px] text-accent-fg">view_kanban</span>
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
          :label="props.isOpen ? item.label : ''"
          :active="item.active"
          :badge="item.badge"
          :to="item.to"
          :is-open="props.isOpen"
        />
      </nav>
    </div>

    <!-- Bottom -->
    <div class="flex flex-col gap-4 mt-auto">
      <AppSidebarItem icon="settings" :label="props.isOpen ? 'Settings' : ''" to="#" :is-open="props.isOpen" />
      <button
        class="flex items-center gap-2 overflow-hidden rounded-lg h-10 bg-accent text-white text-sm font-semibold shadow-lg shadow-accent/25 transition-colors duration-200 hover:bg-accent-hover"
        :class="props.isOpen ? 'px-4 w-full justify-start' : 'w-10 px-0 justify-center self-center'"
      >
        <span class="material-symbols-outlined text-lg">add</span>
        <span v-if="props.isOpen" class="truncate">New Project</span>
      </button>
    </div>
  </aside>
</template>
