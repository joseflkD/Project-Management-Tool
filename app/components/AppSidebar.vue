<script setup>
import AppSidebarItem from './AppSidebarItem.vue'

const props = defineProps({
  isOpen: { type: Boolean, default: true }
})

const project = {
  name: 'Project Manager',
  version: 'Sprint v2.4',
  logo: '/syntra-logo.svg'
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
    'flex flex-col justify-between border-r border-border-dark bg-[#111318] p-4 transition-all duration-300',
    props.isOpen ? 'w-64' : 'w-16'
  ]">
    <!-- Top -->
    <div class="flex flex-col gap-6">
      <!-- Project Info -->
      <div class="flex gap-3 items-center px-2" :class="!props.isOpen ? 'justify-center' : ''">
        <div class="bg-center bg-no-repeat bg-cover rounded-lg size-10 shrink-0 bg-primary/20 flex items-center justify-center">
          <span class="material-symbols-outlined text-primary">grid_view</span>
        </div>
        <div v-if="props.isOpen" class="flex flex-col overflow-hidden">
          <h2 class="text-white text-base font-bold leading-tight truncate">{{ project.name }}</h2>
          <p class="text-text-secondary text-xs font-medium">{{ project.version }}</p>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="flex flex-col gap-2">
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
        class="flex items-center justify-center gap-2 overflow-hidden rounded-lg h-10 bg-primary text-white text-sm font-bold shadow-lg shadow-primary/20 transition-all duration-200 hover:bg-blue-600"
        :class="props.isOpen ? 'px-4 w-full justify-start' : 'w-10 px-0 justify-center'"
      >
        <span class="material-symbols-outlined text-lg">add</span>
        <span v-if="props.isOpen" class="truncate">New Project</span>
      </button>
    </div>
  </aside>
</template>
