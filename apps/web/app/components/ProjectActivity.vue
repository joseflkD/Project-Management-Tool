<script setup>
/**
 * A project's activity log, newest first, 25 at a time. Call refresh()
 * (via a template ref) after changing the project to show the new entries.
 */
const props = defineProps({
  projectId: { type: Number, required: true },
})
const emit = defineEmits(['open-task'])
const { request } = useApi()

const entries = ref([])
const hasMore = ref(false)
const loading = ref(true)
const loadingMore = ref(false)
const error = ref('')

async function refresh() {
  error.value = ''
  try {
    const page = await request(`/projects/${props.projectId}/activity`)
    entries.value = page.data
    hasMore.value = page.has_more
  } catch {
    error.value = "Couldn't load the activity."
  } finally {
    loading.value = false
  }
}

async function loadOlder() {
  loadingMore.value = true
  error.value = ''
  try {
    const page = await request(`/projects/${props.projectId}/activity`, { query: { before: entries.value.at(-1).id } })
    entries.value.push(...page.data)
    hasMore.value = page.has_more
  } catch {
    error.value = "Couldn't load older activity."
  } finally {
    loadingMore.value = false
  }
}

onMounted(refresh)
watch(() => props.projectId, () => {
  loading.value = true
  refresh()
})

defineExpose({ refresh })
</script>

<template>
  <div class="rounded-xl border border-border bg-surface p-5">
    <div v-if="loading" class="flex flex-col gap-4" aria-hidden="true">
      <div v-for="i in 3" :key="i" class="h-10 animate-pulse rounded-lg bg-surface-2"></div>
    </div>
    <template v-else>
      <p v-if="!entries.length && !error" class="text-sm text-muted">
        Nothing yet. Changes to this project's tasks and members will show up here.
      </p>
      <ul v-if="entries.length" class="flex flex-col gap-4">
        <ActivityItem v-for="entry in entries" :key="entry.id" :entry="entry" in-project @open-task="id => emit('open-task', id)" />
      </ul>
      <p v-if="error" role="alert" class="mt-3 flex items-center gap-2 text-sm text-danger">
        {{ error }}
        <button type="button" class="font-semibold text-accent-fg hover:underline" @click="entries.length ? loadOlder() : refresh()">Try again</button>
      </p>
      <button v-if="hasMore && !error" type="button" class="btn-secondary mt-4 w-full" :disabled="loadingMore" @click="loadOlder">
        <span v-if="loadingMore" class="material-symbols-outlined text-[18px] animate-spin" aria-hidden="true">progress_activity</span>
        {{ loadingMore ? 'Loading...' : 'Show older' }}
      </button>
    </template>
  </div>
</template>
