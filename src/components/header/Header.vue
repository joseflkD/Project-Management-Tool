<script setup>
import { ref, inject } from 'vue'

const searchQuery = ref('')

const user = {
  name: 'Leenux, jlk',
  role: 'Product Owner',
  avatar: 'https://lh3.googleusercontent.com/aida-public/AB6AXuA2ZYjd56JxDqDzyqQF9rHD47kwwA-XDnD1naoo0CdpGFyzEWD3pRkaUpVdb0PopSL4_HyAhBIiyF30-VBsSAN4k4Vh8inCE68CpCTfkpejdQZ2UztnwMm2e_k5uW2boHftbfWF3Yma_xDMu83Pc8kn3P_367MB91KLeJFuW1mAv_qifFDBrEgPXQLfMZHAt3lvI8QT7Zu8h20ovs599NKKAkEN4TOXDTvBJ6s2d-Ut3AJ-w2_6EmXl9ubSbCOXTAyVLQ7YhOlVpZA',
}
// Inject the sidebar toggle method (provided by parent)
const toggleSidebar = inject('toggleSidebar')
</script>

<template>
  <header
    class="shrink-0 h-16 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-[#111318] px-6 flex items-center justify-between gap-4">
    <!-- Mobile Menu Button -->
    <div class="flex items-center">
      <button @click="toggleSidebar" class="text-white p-2 rounded hover:bg-[#292e38]">
        <span class="material-symbols-outlined text-2xl">menu</span>
      </button>
      <h2 class="ml-3 text-lg font-bold text-white">S y n t r a</h2>
    </div>

    <!-- Search Bar -->
    <div class="hidden md:flex flex-1 max-w-xl">
      <label class="relative w-full">
        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
          <span class="material-symbols-outlined text-[20px]">search</span>
        </span>
        <input v-model="searchQuery" type="text" placeholder="Search tasks, commits, or issues..."
          class="w-full bg-slate-100 dark:bg-[#292e38] text-slate-900 dark:text-white rounded-lg pl-10 pr-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/50 border-none placeholder:text-slate-400 transition-all" />
      </label>
    </div>

    <!-- Right Actions -->
    <div class="flex items-center gap-3">
      <button class="relative p-2 text-slate-500 hover:text-primary transition-colors">
        <span class="material-symbols-outlined">notifications</span>
        <span
          class="absolute top-2 right-2 size-2 bg-red-500 rounded-full border-2 border-white dark:border-[#111318]"></span>
      </button>
      <div class="h-6 w-px bg-slate-200 dark:bg-slate-700 mx-1"></div>
      <div class="flex items-center gap-3 pl-1">
        <div class="text-right hidden sm:block">
          <p class="text-sm font-medium text-slate-900 dark:text-white">{{ user.name }}</p>
          <p class="text-xs text-slate-500">{{ user.role }}</p>
        </div>
        <div class="size-9 rounded-full bg-cover bg-center border-2 border-slate-100 dark:border-slate-700"
          :style="{ backgroundImage: `url(${user.avatar})` }" :alt="user.name"></div>
      </div>
    </div>
  </header>
</template>
