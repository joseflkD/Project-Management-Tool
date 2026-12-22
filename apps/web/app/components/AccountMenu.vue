<!-- Your initials in the top bar: opens a small panel with your settings, the theme and Log out. -->
<script setup>
const { user, logout } = useAuth()
const router = useRouter()
const route = useRoute()
const open = ref(false)
const button = ref(null)
const root = ref(null)

function onFocusOut(e) {
  if (e.relatedTarget && !e.currentTarget.contains(e.relatedTarget)) open.value = false
}
function onKeydown(e) {
  if (e.key !== 'Escape' || !open.value) return
  open.value = false
  button.value?.focus()
}
// Safari doesn't focus a clicked button, so focusout alone would miss clicks elsewhere
function onPointerDown(e) {
  if (open.value && !root.value?.contains(e.target)) open.value = false
}
onMounted(() => document.addEventListener('pointerdown', onPointerDown))
onBeforeUnmount(() => document.removeEventListener('pointerdown', onPointerDown))
watch(() => route.fullPath, () => { open.value = false })

async function handleLogout() {
  await logout()
  router.push('/login')
}
</script>

<template>
  <div ref="root" class="relative shrink-0" @focusout="onFocusOut" @keydown="onKeydown">
    <button
      ref="button" type="button"
      class="flex size-11 items-center justify-center rounded-full border-2 border-fg text-sm font-bold text-fg transition-colors hover:bg-fg/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg focus-visible:ring-offset-2 focus-visible:ring-offset-bg"
      :aria-expanded="open" aria-controls="account-panel" :aria-label="`Your account, ${user?.name ?? ''}`"
      @click="open = !open"
    >{{ initials(user?.name) }}</button>
    <div v-if="open" id="account-panel" class="absolute right-0 top-full z-50 mt-2 w-60 rounded-2xl border border-border bg-surface p-2 shadow-xl shadow-black/15">
      <div class="px-3 py-2">
        <p class="truncate font-semibold text-fg">{{ user?.name ?? 'User' }}</p>
        <p class="truncate text-xs text-muted">{{ user?.role ?? 'Member' }}</p>
      </div>
      <NuxtLink to="/settings" class="flex min-h-11 items-center rounded-xl px-3 text-sm font-medium text-fg hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg">Settings</NuxtLink>
      <ThemeToggle labelled />
      <button type="button" class="flex min-h-11 w-full items-center rounded-xl px-3 text-left text-sm font-medium text-fg hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg" @click="handleLogout">Log out</button>
    </div>
  </div>
</template>
