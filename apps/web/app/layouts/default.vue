<!--
  layouts/default.vue — a top bar, the page, and on phones a bottom bar with
  the main pages. The page itself scrolls, so both bars stay put.
-->
<script setup>
const newTask = ref(false)
const { refresh: refreshTaskCounts } = useMyTaskCounts()
const { bump } = useTasksChanged()

async function onTaskSaved() {
  newTask.value = false
  bump() // for lists that aren't loaded with useFetch
  await Promise.all([refreshNuxtData(), refreshTaskCounts()])
}
</script>

<template>
  <div class="flex h-dvh flex-col overflow-hidden bg-bg text-fg antialiased">
    <!-- For keyboard users: jump past the top bar -->
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-full focus:bg-accent focus:px-5 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-bg">
      Skip to content
    </a>
    <AppHeader @new-task="newTask = true" />
    <main id="main" tabindex="-1" class="custom-scrollbar min-h-0 flex-1 overflow-y-auto focus:outline-none">
      <slot />
    </main>
    <AppBottomNav />
    <!-- Browser only: dialogs teleport to <body>, and the server would add this
         one in a different order from the page's own -->
    <ClientOnly>
      <TaskFormModal :open="newTask" @close="newTask = false" @saved="onTaskSaved" />
    </ClientOnly>
  </div>
</template>
