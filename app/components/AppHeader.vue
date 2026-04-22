<script setup>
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
  <header class="shrink-0 h-16 border-b border-border-dark bg-[#111318] px-6 flex items-center justify-between gap-4">
    <!-- Menu + Title -->
    <div class="flex items-center">
      <button @click="emit('toggle-sidebar')" class="text-white p-2 rounded hover:bg-[#292e38] transition-colors">
        <span class="material-symbols-outlined text-2xl">menu</span>
      </button>
      <h2 class="ml-3 text-lg font-bold text-white tracking-widest">S y n t r a</h2>
    </div>

    <!-- Search -->
    <div class="hidden md:flex flex-1 max-w-xl">
      <label class="relative w-full">
        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-text-secondary">
          <span class="material-symbols-outlined text-[20px]">search</span>
        </span>
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search tasks, commits, or issues..."
          class="w-full bg-[#292e38] text-white rounded-lg pl-10 pr-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary/50 border-none placeholder:text-text-secondary transition-all"
        />
      </label>
    </div>

    <!-- Right Actions -->
    <div class="flex items-center gap-3">
      <button class="relative p-2 text-text-secondary hover:text-primary transition-colors">
        <span class="material-symbols-outlined">notifications</span>
        <span class="absolute top-2 right-2 size-2 bg-red-500 rounded-full border-2 border-[#111318]"></span>
      </button>
      <div class="h-6 w-px bg-border-dark mx-1"></div>
      <div class="flex items-center gap-3 pl-1">
        <div class="text-right hidden sm:block">
          <p class="text-sm font-medium text-white">{{ user?.name ?? 'User' }}</p>
          <p class="text-xs text-text-secondary">{{ user?.role ?? 'Member' }}</p>
        </div>
        <button
          @click="handleLogout"
          class="size-9 rounded-full bg-primary/20 border-2 border-primary/30 flex items-center justify-center text-primary font-bold text-sm hover:bg-primary/30 transition-colors"
          :title="`Logout ${user?.name}`"
        >
          {{ user?.name?.[0]?.toUpperCase() ?? 'U' }}
        </button>
      </div>
    </div>
  </header>
</template>
