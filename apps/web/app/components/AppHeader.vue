<script setup>
defineProps({
  menuOpen: { type: Boolean, default: false }, // phone menu state, for screen readers
})
const emit = defineEmits(['toggle-sidebar'])
const { user, logout } = useAuth()
const router = useRouter()

const searchQuery = ref('')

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

    <!-- Search -->
    <div class="hidden md:flex flex-1 max-w-xl">
      <label class="relative w-full">
        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-muted">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">search</span>
        </span>
        <input
          v-model="searchQuery"
          type="search"
          aria-label="Search"
          placeholder="Search tasks, commits, or issues..."
          class="w-full rounded-lg border border-border bg-surface-2 pl-10 pr-4 py-2 text-sm text-fg placeholder:text-muted focus:border-accent focus:ring-1 focus:ring-accent transition-colors"
        />
      </label>
    </div>

    <!-- Right Actions -->
    <div class="flex items-center gap-2">
      <ThemeToggle />
      <button class="relative inline-flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-fg transition-colors" aria-label="Notifications">
        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">notifications</span>
        <span class="absolute top-2 right-2 size-2 rounded-full bg-danger ring-2 ring-surface"></span>
      </button>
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
