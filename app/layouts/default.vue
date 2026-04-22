<!-- layouts/default.vue — wraps all pages that use the sidebar + header shell -->
<template>
  <div class="flex h-screen bg-background-dark text-white font-display overflow-hidden antialiased dark">
    <AppSidebar :is-open="isSidebarOpen" />
    <div class="flex-1 flex flex-col h-full overflow-hidden relative">
      <AppHeader @toggle-sidebar="toggleSidebar" />
      <main class="flex-1 overflow-y-auto custom-scrollbar">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
const isSidebarOpen = ref(true)

function toggleSidebar() {
  isSidebarOpen.value = !isSidebarOpen.value
}

provide('toggleSidebar', toggleSidebar)
</script>
