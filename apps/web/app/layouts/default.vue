<!--
  layouts/default.vue — a side menu and the page on wide screens;
  below lg, a bar along the top and one with the main pages at the bottom.
  The page itself scrolls, so the menu and bars stay put.
-->
<script setup>
const newTask = ref(false)
const { refresh: refreshTaskCounts } = useMyTaskCounts()
const { bump, lastAdded } = useTasksChanged()

async function onTaskSaved(task) {
  newTask.value = false
  bump() // for lists that aren't loaded with useFetch
  await Promise.all([refreshNuxtData(), refreshTaskCounts()])
  lastAdded.value = task
}
</script>

<template>
  <div class="flex h-dvh flex-col overflow-hidden bg-side lg:flex-row text-fg antialiased">
    <!-- For keyboard users: jump past the menu -->
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-[10px] focus:bg-accent focus:px-5 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-bg">
      Skip to content
    </a>
    <AppHeader @new-task="newTask = true" />
    <main id="main" tabindex="-1" class="custom-scrollbar min-h-0 min-w-0 flex-1 overflow-y-auto bg-page focus:outline-none lg:rounded-l-[24px]">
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
