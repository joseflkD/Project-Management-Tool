<!--
  The top bar: logo, main pages (md and up; phones have AppBottomNav),
  search, New task and the account menu. @new-task opens the dialog.
-->
<script setup>
const emit = defineEmits(['new-task'])
const { refresh: refreshTaskCounts } = useMyTaskCounts()
const nav = useMainNav()
onMounted(refreshTaskCounts)

// A project's page has its own New task button, which adds to that project
const route = useRoute()
const onProject = computed(() => /^\/projects\/\d+/.test(route.path))
</script>

<template>
  <header class="flex h-[68px] shrink-0 items-center gap-2 px-4 sm:px-8 lg:gap-6">
    <NuxtLink to="/dashboard" aria-label="Tasklane home" class="mr-1 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg">
      <BrandLogo />
    </NuxtLink>

    <nav aria-label="Main" class="hidden md:flex md:gap-4 lg:gap-6">
      <NuxtLink
        v-for="item in nav" :key="item.to" :to="item.to"
        :aria-current="item.active ? 'page' : undefined"
        :class="[
          'flex min-h-11 items-center gap-1.5 whitespace-nowrap rounded-lg text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg lg:text-base',
          item.active ? 'font-bold text-fg' : 'font-medium text-muted hover:text-fg',
        ]"
      >
        {{ item.label }}
        <template v-if="item.badge">
          <span class="text-xs font-normal tabular-nums text-muted" aria-hidden="true">{{ item.badge }}</span>
          <span class="sr-only">, {{ item.badge }} open</span>
        </template>
      </NuxtLink>
    </nav>

    <div class="flex min-w-0 flex-1 items-center justify-end gap-2 sm:gap-3">
      <GlobalSearch />
      <button v-if="!onProject" type="button" class="btn-primary shrink-0 !px-0 max-lg:w-11 lg:!px-5" @click="emit('new-task')">
        <span class="material-symbols-outlined text-[20px] lg:hidden" aria-hidden="true">add</span>
        <span class="max-lg:sr-only">New task</span>
      </button>
      <AccountMenu />
    </div>
  </header>
</template>
