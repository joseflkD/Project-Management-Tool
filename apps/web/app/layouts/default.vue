<!--
  layouts/default.vue — sidebar + header shell.
  Desktop (md and up): the sidebar sits beside the page and the menu button
  collapses it to icons. Phones: it is hidden and the menu button slides it
  in over the page.
-->
<template>
  <div class="flex h-screen bg-bg text-fg font-display overflow-hidden antialiased">
    <!-- For keyboard users: jump past the sidebar and header -->
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-lg focus:bg-accent focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg">
      Skip to content
    </a>
    <!-- Dimmed backdrop behind the phone menu; tap to close -->
    <Transition
      enter-active-class="transition-opacity duration-200"
      enter-from-class="opacity-0"
      leave-active-class="transition-opacity duration-200"
      leave-to-class="opacity-0"
    >
      <div
        v-if="isMobileMenuOpen"
        class="fixed inset-0 z-30 bg-black/50 md:hidden"
        aria-hidden="true"
        @click="closeMobileMenu"
      ></div>
    </Transition>

    <AppSidebar
      :collapsed="isCollapsed"
      :mobile-open="isMobileMenuOpen"
      @close="closeMobileMenu"
    />

    <div class="flex-1 flex flex-col h-full min-w-0 overflow-hidden relative">
      <AppHeader :menu-open="isMobileMenuOpen" @toggle-sidebar="toggleSidebar" />
      <main id="main" tabindex="-1" class="flex-1 overflow-y-auto custom-scrollbar focus:outline-none">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
// Tailwind's md breakpoint: below this the sidebar becomes a slide-out menu
const MOBILE_QUERY = '(max-width: 767px)'

const isCollapsed = ref(false)      // desktop: icons only
const isMobileMenuOpen = ref(false) // phones: menu slid in

function isMobile() {
  return import.meta.client && window.matchMedia(MOBILE_QUERY).matches
}

function toggleSidebar() {
  if (isMobile()) isMobileMenuOpen.value = !isMobileMenuOpen.value
  else isCollapsed.value = !isCollapsed.value
}

function closeMobileMenu() {
  isMobileMenuOpen.value = false
}

// Close the phone menu after navigating
const route = useRoute()
watch(() => route.fullPath, closeMobileMenu)

// Close it with Escape, and when the window grows to desktop size
function onKeydown(e) {
  if (e.key === 'Escape') closeMobileMenu()
}
let mediaQuery
function onMediaChange(e) {
  if (!e.matches) closeMobileMenu()
}
onMounted(() => {
  window.addEventListener('keydown', onKeydown)
  mediaQuery = window.matchMedia(MOBILE_QUERY)
  mediaQuery.addEventListener('change', onMediaChange)
})
onBeforeUnmount(() => {
  window.removeEventListener('keydown', onKeydown)
  mediaQuery?.removeEventListener('change', onMediaChange)
})

provide('toggleSidebar', toggleSidebar)
</script>
