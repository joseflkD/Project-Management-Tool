<!--
  A teammate's open tasks in the projects you share. Clicking one emits
  `open` so the page can show it in the task dialog.
-->
<script setup>
const props = defineProps({
  open:   { type: Boolean, default: false },
  person: { type: Object, default: null },
})
const emit = defineEmits(['close', 'open'])

const { request } = useApi()
const tasks = ref([])
const loading = ref(false)
const error = ref('')

async function load() {
  if (!props.person) return
  loading.value = true
  error.value = ''
  try {
    tasks.value = await request(`/team/${props.person.id}/tasks`)
  } catch {
    error.value = "Couldn't load their tasks."
  } finally {
    loading.value = false
  }
}

watch(() => props.open, (open) => {
  if (open) {
    tasks.value = []
    load()
  }
}, { immediate: true })

function dueText(on) {
  if (!on) return null
  if (on < localDate()) return { text: `Overdue · ${shortDate(on)}`, cls: 'text-danger font-semibold' }
  if (on === localDate()) return { text: 'Today', cls: 'text-warning font-semibold' }
  return { text: shortDate(on), cls: 'text-muted' }
}
</script>

<template>
  <AppModal :open="open" :title="person ? `${person.is_me ? 'Your' : `${person.name}'s`} open tasks` : 'Open tasks'" wide @close="emit('close')">
    <p class="-mt-2 mb-4 text-xs text-muted">In the projects you share. Click a task to open it.</p>

    <div v-if="loading && !tasks.length" class="space-y-2">
      <div v-for="n in 3" :key="n" class="h-14 animate-pulse rounded-lg bg-surface-2"></div>
    </div>
    <div v-else-if="error" class="flex flex-col items-center gap-3 py-6 text-center">
      <p class="text-fg">{{ error }}</p>
      <button class="btn-secondary" @click="load">Try again</button>
    </div>
    <p v-else-if="!tasks.length" class="rounded-lg border border-dashed border-border py-8 text-center text-sm text-muted">
      No open tasks. 🎉
    </p>
    <ul v-else class="divide-y divide-border overflow-hidden rounded-xl border border-border">
      <li v-for="task in tasks" :key="task.id">
        <button
          type="button"
          class="flex w-full flex-wrap items-center gap-x-3 gap-y-1 px-4 py-3 text-left transition-colors hover:bg-surface-2/50 focus-visible:outline-none focus-visible:bg-surface-2/50"
          @click="emit('open', task)"
        >
          <span class="min-w-0 flex-1">
            <span class="block text-sm font-medium text-fg">
              <template v-if="task.type === 'bug'"><span class="material-symbols-outlined align-[-3px] mr-1 text-[16px] text-danger" title="Bug" aria-hidden="true">bug_report</span><span class="sr-only">Bug: </span></template>{{ task.title }}
            </span>
            <span class="mt-0.5 block text-xs text-muted">
              <span class="font-mono font-semibold text-accent-fg">{{ task.code }}</span> · {{ task.project.name }} · {{ task.status_label }}
            </span>
          </span>
          <span :class="['rounded border px-1.5 text-[11px] font-semibold capitalize', TONE_CLASSES[PRIORITY_TONES[task.priority] ?? 'muted'].soft]">{{ task.priority }}</span>
          <span v-if="dueText(task.due_on)" :class="['w-28 text-right text-xs whitespace-nowrap', dueText(task.due_on).cls]">{{ dueText(task.due_on).text }}</span>
          <span v-else class="w-28 text-right text-xs text-muted/60">—</span>
        </button>
      </li>
    </ul>
  </AppModal>
</template>
