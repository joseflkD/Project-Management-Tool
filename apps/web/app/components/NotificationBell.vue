<!--
  The bell beside the logo (in the top bar on phones), with how many
  notifications are new. Opening the list doesn't mark them as read; opening
  one does, or "Mark all as read".
-->
<script setup>
defineProps({ compact: Boolean }) // the minimized side menu: under the logo, its list to the right

const { items, unread, failed, refresh, markRead, markAllRead } = useNotifications()
const { open, root, button, onFocusOut, onKeydown } = useDisclosure()

function toggle() {
  open.value = !open.value
  if (open.value) refresh()
}
function onOpen(item) {
  markRead(item)
  open.value = false // even when it links to the page you're on
}
async function onMarkAll() {
  button.value?.focus() // the button they pressed is about to go
  await markAllRead()
}

const DID = {
  'task.assigned': 'gave you',
  'task.commented': 'commented on',
  'task.finished': 'finished',
  'project.added': 'added you to',
}
const label = computed(() => (unread.value ? `Notifications, ${unread.value} new` : 'Notifications'))

// Said once when more arrive, not for the ones already there
const announced = ref('')
watch(unread, (now, before) => {
  announced.value = items.value && now > before ? `${now} new ${now === 1 ? 'notification' : 'notifications'}` : ''
})
</script>

<template>
  <div ref="root" :class="['shrink-0', compact ? 'lg:relative lg:self-center' : 'lg:absolute lg:right-3 lg:top-[calc(var(--top)-3px)]']" @focusout="onFocusOut" @keydown="onKeydown">
    <button
      ref="button" type="button"
      :class="['relative flex size-11 items-center justify-center rounded-[10px] text-white transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white', open && 'bg-white/15']"
      :aria-expanded="open" aria-controls="notifications-panel" :aria-label="label" :data-tip="label" @click="toggle"
    >
      <span class="material-symbols-outlined text-[22px]" aria-hidden="true">notifications</span>
      <span v-if="unread" class="absolute right-0.5 top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-sun px-1 text-xs font-semibold tabular-nums text-on-sun" aria-hidden="true">{{ unread > 99 ? '99+' : unread }}</span>
    </button>
    <span class="sr-only" aria-live="polite">{{ announced }}</span>

    <section
      v-if="open" id="notifications-panel" aria-labelledby="notifications-heading"
      class="custom-scrollbar fixed inset-x-2 top-[68px] z-50 max-h-[min(72dvh,560px)] overflow-y-auto overscroll-contain rounded-2xl border border-border bg-surface p-2 text-fg shadow-xl shadow-black/15 sm:absolute sm:inset-x-auto sm:right-8 sm:w-[384px] lg:right-auto"
      :class="compact ? 'lg:left-full lg:top-0 lg:ml-3' : 'lg:left-0 lg:top-full lg:mt-2'"
    >
      <div class="flex min-h-11 items-center justify-between gap-3 px-2.5">
        <h2 id="notifications-heading" class="section-title">Notifications</h2>
        <button v-if="unread" type="button" class="link-button -mr-2" @click="onMarkAll">Mark all as read</button>
      </div>

      <div v-if="!items && failed" class="px-2.5 pb-3 text-sm text-muted">
        <p>Couldn't load your notifications.</p>
        <button type="button" class="btn-secondary mt-3" @click="refresh">Try again</button>
      </div>
      <div v-else-if="!items" class="space-y-2 p-2.5" aria-busy="true">
        <div v-for="n in 3" :key="n" class="h-11 animate-pulse rounded-lg bg-surface-2"></div>
      </div>
      <p v-else-if="!items.length" class="px-2.5 pb-4 text-sm text-muted">
        Nothing yet. You'll hear here when someone gives you a task, comments on one of yours, finishes one you added or adds you to a project.
      </p>
      <ul v-else>
        <li v-for="n in items" :key="n.id">
          <NuxtLink
            :to="n.task ? `/projects/${n.project.id}?task=${n.task.id}` : `/projects/${n.project.id}`"
            class="flex gap-3 rounded-xl p-2.5 text-sm hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-fg"
            @click="onOpen(n)"
          >
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-soft text-xs font-semibold text-accent-fg" aria-hidden="true">{{ initials(n.actor?.name) }}</span>
            <span class="min-w-0 flex-1 leading-snug [overflow-wrap:anywhere]">
              <span class="line-clamp-3"><span class="font-semibold">{{ n.actor?.name ?? 'Someone' }}</span> {{ DID[n.type] ?? 'changed' }} <span class="font-semibold">{{ n.task?.title ?? n.project.name }}</span></span>
              <span class="mt-0.5 block text-muted">{{ n.task ? `${n.project.name}, ` : '' }}<time :datetime="n.created_at" :title="fullTime(n.created_at)">{{ timeAgo(n.created_at) }}</time></span>
            </span>
            <span v-if="!n.read" class="mt-1.5 size-[9px] shrink-0 rounded-full bg-accent"><span class="sr-only">New</span></span>
          </NuxtLink>
        </li>
      </ul>
    </section>
  </div>
</template>
