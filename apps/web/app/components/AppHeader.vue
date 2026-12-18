<script setup>
defineProps({
  menuOpen: { type: Boolean, default: false }, // phone menu state, for screen readers
})
const emit = defineEmits(['toggle-sidebar'])
const { user, logout } = useAuth()
const router = useRouter()

async function handleLogout() {
  await logout()
  router.push('/login')
}
</script>

<template>
  <header class="shrink-0 h-16 border-b border-border bg-surface/80 backdrop-blur px-4 sm:px-6 flex items-center justify-between gap-4">
    <!-- Menu -->
    <button
      class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-fg transition-colors"
      aria-label="Toggle sidebar"
      aria-controls="app-sidebar"
      :aria-expanded="menuOpen"
      @click="emit('toggle-sidebar')"
    >
      <span class="material-symbols-outlined text-[22px]" aria-hidden="true">menu</span>
    </button>

    <GlobalSearch />

    <!-- Right Actions -->
    <div class="flex items-center gap-2">
      <ThemeToggle />
      <div class="h-6 w-px bg-border mx-1"></div>
      <div class="flex items-center gap-3 pl-1">
        <div class="text-right hidden sm:block">
          <p class="text-sm font-medium text-fg">{{ user?.name ?? 'User' }}</p>
          <p class="text-xs text-muted">{{ user?.role ?? 'Member' }}</p>
        </div>
        <button
          class="size-9 rounded-full bg-accent/15 ring-2 ring-accent/30 flex items-center justify-center text-accent-fg font-bold text-sm hover:bg-accent/25 transition-colors"
          :title="`Log out ${user?.name ?? ''}`.trim()"
          aria-label="Log out"
          @click="handleLogout"
        >
          {{ user?.name?.[0]?.toUpperCase() ?? 'U' }}
        </button>
      </div>
    </div>
  </header>
</template>
