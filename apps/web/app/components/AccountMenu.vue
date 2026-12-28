<!-- You, at the foot of the side menu (your initials in the top bar): opens a small panel with your settings, the theme and Log out. -->
<script setup>
defineProps({ compact: Boolean }) // the minimized side menu: just your initials
const { user, logout } = useAuth()
const router = useRouter()
const { open, root, button, onFocusOut, onKeydown } = useDisclosure()

async function handleLogout() {
  await logout()
  router.push('/login')
}
</script>

<template>
  <div ref="root" class="relative shrink-0 lg:mt-2" @focusout="onFocusOut" @keydown="onKeydown">
    <button
      ref="button" type="button"
      :class="compact ? '' : 'lg:justify-start'"
      class="flex min-h-11 min-w-11 items-center justify-center gap-2.5 rounded-[10px] text-base text-white transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white lg:w-full lg:px-2"
      :aria-expanded="open" aria-controls="account-panel" data-tip="Your account" :aria-label="`Your account, ${user?.name ?? ''}`"
      @click="open = !open"
    >
      <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-xs font-semibold text-white" aria-hidden="true">{{ initials(user?.name) }}</span>
      <span v-if="!compact" class="hidden truncate lg:block" aria-hidden="true">{{ user?.name }}</span>
    </button>
    <div v-if="open" id="account-panel" class="absolute right-0 top-full z-50 mt-2 w-60 lg:bottom-full lg:left-0 lg:right-auto lg:top-auto lg:mb-2 lg:mt-0 lg:w-52 rounded-2xl border border-border bg-surface p-2 shadow-xl shadow-black/15">
      <div class="px-3 py-2">
        <p class="truncate font-semibold text-fg">{{ user?.name ?? 'User' }}</p>
        <p class="truncate text-xs text-muted">{{ user?.role ?? 'Member' }}</p>
      </div>
      <NuxtLink v-if="canSeeCustomers(user)" to="/customers" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-fg hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg lg:hidden">Customers</NuxtLink>
      <NuxtLink v-if="user?.role === 'Admin'" to="/users" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-fg hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg lg:hidden">Users</NuxtLink>
      <NuxtLink to="/settings" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-fg hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg">Settings</NuxtLink>
      <ThemeToggle labelled />
      <button type="button" class="flex min-h-11 w-full items-center rounded-xl px-3 text-left text-sm font-medium text-fg hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg" @click="handleLogout">Log out</button>
    </div>
  </div>
</template>
