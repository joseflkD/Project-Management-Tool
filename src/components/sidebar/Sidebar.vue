<script setup>
import { ref, defineProps } from 'vue'
import { RouterLink } from 'vue-router'
import SidebarItem from './SidebarItem.vue'

const project = {
  name: 'Project Manager',
  version: 'Sprint v2.4',
  logo: 'https://lh3.googleusercontent.com/aida-public/AB6AXuAS8HNUBOvUvxHZuEfx9fwdvHzeo-4m7VrZBagLmw_Srab-_ZZF_rqWewH3i0inJWNuHCFqkanmIEBxxR6rrfvoQYuJHF_ALxy3OombnpqiGCVzsVsg0XSRha7TT9BzI3Ipchm6C7YsW3qn49H46MBc-guGgiECKpUrpDbuDPR9qczhwGs3P1As7XzHZF14GS9jx5RjtkLJX_Uv7VbWc8IGf-glCUKCY345ew00qi0mgomHcrjajSGqwTF14J71cXiy5_KUcFeg8Ro',
}

const navItems = [
  { icon: 'grid_view', label: 'Dashboard', href: '#', active: true },
  { icon: 'folder_open', label: 'Projects', href: '#' },
  { icon: 'task_alt', label: 'My Tasks', href: '#', badge: 4 },
  { icon: 'group', label: 'Team', href: '#' },
  { icon: 'bar_chart', label: 'Reports', href: '#' },
]

const props = defineProps({
  isOpen: { type: Boolean, default: true } // receive reactive prop from parent
})
</script>

<template>
  <aside :class="[
    'flex flex-col justify-between border-r border-border-dark bg-[#111318] p-4 transition-all duration-300',
    props.isOpen ? 'w-64' : 'w-16'
  ]">
    <!-- Top Section: Project Info + Navigation -->
    <div class="flex flex-col gap-6">
      <!-- Project Info -->
      <div class="flex gap-3 items-center px-2" :class="!props.isOpen ? 'justify-center' : ''">
        <div class="bg-center bg-no-repeat bg-cover rounded-lg size-10 shrink-0"
          :style="{ backgroundImage: `url(${project.logo})` }" :alt="project.name"></div>
        <div v-if="props.isOpen" class="flex flex-col overflow-hidden">
          <h1 class="text-slate-900 dark:text-white text-base font-bold leading-tight truncate">{{ project.name }}</h1>
          <p class="text-slate-500 dark:text-[#9da6b8] text-xs font-medium">{{ project.version }}</p>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="flex flex-col gap-2">
        <SidebarItem v-for="item in navItems" :key="item.label" :icon="item.icon"
          :label="props.isOpen ? item.label : ''" :active="item.active" :badge="item.badge" :href="item.href"
          :isOpen="isOpen" />
      </nav>
    </div>

    <!-- Bottom Actions -->
    <div class="flex flex-col gap-4 mt-auto">
      <!-- Settings Item -->
      <SidebarItem :icon="'settings'" :label="props.isOpen ? 'Settings' : ''" href="#" :isOpen="props.isOpen" />

      <!-- New Project Button -->
      <button
        class="flex items-center justify-center gap-2 overflow-hidden rounded-lg h-10 bg-primary text-white text-sm font-bold shadow-lg shadow-primary/20 transition-all duration-200 hover:bg-blue-600"
        :class="props.isOpen ? 'px-4 w-full justify-start' : 'w-7 px-0 justify-center'">
        <span class="material-symbols-outlined text-lg">add</span>
        <span v-if="props.isOpen" class="truncate">New Project</span>
      </button>
    </div>
  </aside>
</template>