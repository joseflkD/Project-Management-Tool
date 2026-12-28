<!--
  The side menu on wide screens (lg): search, the main pages and your
  projects. Below that it's a bar along the top, and AppBottomNav has the
  pages. @new-task opens the dialog; on wide screens each page has its own
  New task button. The side menu can be minimized to icons, whose names show
  beside them on hover and focus. On short screens it tightens up, then the
  list of projects scrolls while the pages around it stay put.
-->
<script setup>
const emit = defineEmits(['new-task'])
const { refresh: refreshTaskCounts } = useMyTaskCounts()
const nav = useMainNav()
onMounted(refreshTaskCounts)

const route = useRoute()
// A project's page has its own New task button, which adds to that project
const projectId = computed(() => Number(route.path.match(/^\/projects\/(\d+)/)?.[1]) || null)

// Your projects under way. Reloads when you come and go from a project, so
// new, left and deleted ones are right.
const { data: projects, refresh } = useNavProjects()
watch(projectId, () => refresh())
const current = computed(() => projects.value.filter(p => ['active', 'on_hold'].includes(p.status)))
const pages = to => nav.value.find(i => i.to === to)
const { user } = useAuth()
const more = computed(() => [
  // On small screens these two are in the account menu
  ...canSeeCustomers(user.value) ? [{ to: '/customers', label: 'Customers', icon: 'handshake', active: /^\/customers(\/|$)/.test(route.path) }] : [],
  ...['/team', '/reports'].map(pages),
  ...user.value?.role === 'Admin' ? [{ to: '/users', label: 'Users', icon: 'manage_accounts', active: route.path === '/users' }] : [],
])

// Minimized to icons, on wide screens. In a cookie, so the server draws it right.
const compact = useCookie('tasklane-menu-small', { default: () => false, sameSite: 'lax', maxAge: 365 * 86400 })

const linkClass = active => [
  'side-row flex shrink-0 items-center gap-2.5 rounded-xl text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset',
  active ? 'menu-tab focus-visible:ring-fg' : 'mr-3 text-white transition-colors hover:bg-white/10 focus-visible:ring-white',
  // The current page's tab is 12px wider: the padding keeps its icon in line
  compact.value ? ['justify-center', active && 'pr-3'] : 'px-3',
]

// Your projects scroll when there isn't room; on a very short screen so does
// everything between search and your account
const middle = ref(null)
const list = ref(null)
const middleFade = useScrollFade(middle)
const listFade = useScrollFade(list, 16)
async function showCurrent() {
  await nextTick()
  middle.value?.querySelector('[aria-current="page"]')?.scrollIntoView({ block: 'nearest' })
}
onMounted(() => {
  showCurrent()
  window.addEventListener('resize', showCurrent)
})
onBeforeUnmount(() => window.removeEventListener('resize', showCurrent))
watch([() => route.path, compact, () => current.value.length], showCurrent)

// The name of the icon pointed at. One for the whole menu, placed by hand,
// since the list scrolls and would cut off anything sticking out of it.
const tip = ref(null) // { text, top, left }
function showTip(e) {
  if (e.type === 'pointerover' && e.pointerType !== 'mouse') return
  const el = compact.value && e.target.closest('[data-tip]')
  if (!el || (e.type === 'focusin' && !el.matches(':focus-visible')) || el.getAttribute('aria-expanded') === 'true') {
    tip.value = null
    return
  }
  const box = el.getBoundingClientRect()
  tip.value = { text: el.dataset.tip, top: box.top + box.height / 2, left: box.right + 8 }
}
const hideTip = () => { tip.value = null }
watch([() => route.fullPath, compact], hideTip)
</script>

<template>
  <header
    :class="['relative z-30 flex h-16 shrink-0 items-center gap-1 bg-side px-4 text-white max-[340px]:px-3 sm:gap-2 sm:px-8 lg:h-dvh lg:flex-col lg:items-stretch side-menu lg:px-3', compact ? 'lg:w-[76px] lg:gap-1' : 'lg:w-60 lg:gap-0']"
    @pointerover="showTip" @pointerleave="hideTip" @focusin="showTip" @focusout="hideTip" @click="hideTip" @keydown.esc="hideTip" @scroll.capture="hideTip"
  >
    <NuxtLink
      to="/dashboard" aria-label="Tasklane home"
      :class="['mr-auto rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white lg:mr-0 lg:py-1', compact ? 'lg:mb-1 lg:self-center lg:px-1.5' : 'lg:mb-4 lg:self-start lg:px-3']"
    >
      <BrandLogo on-side :compact="compact" />
    </NuxtLink>

    <GlobalSearch :compact="compact" />
    <NotificationBell :compact="compact" />

    <div ref="middle" :style="middleFade" class="side-middle no-scrollbar -mr-3 hidden min-h-0 flex-1 flex-col overflow-y-auto overscroll-contain lg:flex">
      <nav aria-label="Main" class="shrink-0">
        <NuxtLink
          v-for="item in ['/dashboard', '/my-tasks'].map(pages)" :key="item.to" :to="item.to"
          :aria-current="item.active ? 'page' : undefined"
          :class="linkClass(item.active)" :data-tip="item.badge ? `${item.label}, ${item.badge} open` : item.label"
        >
          <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ item.icon }}</span>
          <span :class="compact && 'sr-only'">{{ item.label }}</span>
          <template v-if="item.badge">
            <span v-if="!compact" class="ml-auto text-sm font-normal tabular-nums" aria-hidden="true">{{ item.badge }}</span>
            <span class="sr-only">, {{ item.badge }} open</span>
          </template>
        </NuxtLink>
      </nav>

      <!-- At least one and a half of the projects stay in view -->
      <nav aria-label="Projects" class="side-projects flex flex-col" :style="{ minHeight: `calc(var(--row) * ${2 + Math.min(current.length, 1.5)})` }">
        <NuxtLink
          to="/projects" :aria-current="route.path === '/projects' ? 'page' : undefined"
          :class="linkClass(route.path === '/projects')" data-tip="Projects"
        >
          <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ pages('/projects').icon }}</span>
          <span :class="compact && 'sr-only'">Projects</span>
        </NuxtLink>
        <!-- Its padding leaves room for the current tab's curves, over the rows beside it -->
        <div ref="list" :style="listFade" class="no-scrollbar pointer-events-none -my-4 flex min-h-0 flex-col overflow-y-auto overscroll-contain py-4 [scroll-padding-block:44px]">
        <NuxtLink
          v-for="p in current" :key="p.id" :to="`/projects/${p.id}`" class="pointer-events-auto"
          :aria-current="projectId === p.id ? 'page' : undefined"
          :class="[linkClass(projectId === p.id), laneClass(p.color), projectId !== p.id && 'on-side']" :data-tip="p.name"
        >
          <!-- Minimized, the first letters of its key: a dot alone wouldn't tell projects apart -->
          <span v-if="compact" class="flex h-7 min-w-8 items-center justify-center rounded-lg bg-lane-soft px-1 text-xs font-semibold" aria-hidden="true">{{ p.key.slice(0, 3) }}</span>
          <span v-else class="flex w-[22px] shrink-0 justify-center" aria-hidden="true"><span class="size-[9px] rounded-full bg-lane-strong"></span></span>
          <span :class="compact ? 'sr-only' : 'truncate'" :title="compact ? undefined : p.name">{{ p.name }}</span>
        </NuxtLink>
        </div>
        <NuxtLink to="/projects?new=1" :class="linkClass(false)" data-tip="New project">
          <span class="material-symbols-outlined w-[22px] text-center text-[20px]" aria-hidden="true">add</span>
          <span :class="compact && 'sr-only'">New project</span>
        </NuxtLink>
      </nav>

      <nav aria-label="More" class="shrink-0">
        <NuxtLink
          v-for="item in more" :key="item.to" :to="item.to"
          :aria-current="item.active ? 'page' : undefined"
          :class="linkClass(item.active)" :data-tip="item.label"
        >
          <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ item.icon }}</span>
          <span :class="compact && 'sr-only'">{{ item.label }}</span>
        </NuxtLink>
      </nav>
    </div>

    <button
      type="button" data-tip="Expand menu"
      :class="['hidden min-h-11 shrink-0 items-center gap-2.5 rounded-xl text-base text-white transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white lg:flex', compact ? 'justify-center' : 'px-3']"
      @click="compact = !compact"
    >
      <span class="material-symbols-outlined text-[22px]" aria-hidden="true">{{ compact ? 'left_panel_open' : 'left_panel_close' }}</span>
      <span :class="compact && 'sr-only'">{{ compact ? 'Expand menu' : 'Minimize menu' }}</span>
    </button>

    <button v-if="!projectId" type="button" class="btn-primary w-11 shrink-0 !px-0 lg:hidden" aria-label="New task" @click="emit('new-task')">
      <span class="material-symbols-outlined text-[20px]" aria-hidden="true">add</span>
    </button>
    <AccountMenu :compact="compact" />

    <span
      v-if="tip" aria-hidden="true" :style="{ top: `${tip.top}px`, left: `${tip.left}px` }"
      class="pointer-events-none fixed z-50 hidden max-w-64 -translate-y-1/2 truncate rounded-lg bg-fg px-2.5 py-1.5 text-sm font-medium text-bg shadow-lg shadow-black/20 lg:block"
    >{{ tip.text }}</span>
  </header>
</template>
