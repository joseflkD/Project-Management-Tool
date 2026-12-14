<script setup>
definePageMeta({ middleware: 'auth' })

const route = useRoute()
const apiBase = useRuntimeConfig().public.apiBase
const headers = useApiHeaders()
const { request } = useApi()

const { data: project, error, refresh } = useFetch(() => `/projects/${route.params.id}`, { baseURL: apiBase, headers })
const { data: tasks, pending: tasksPending } = useFetch(() => `/projects/${route.params.id}/tasks`, { baseURL: apiBase, headers, default: () => [] })

useHead(() => ({ title: project.value ? `${project.value.name} – Tasklane` : 'Project – Tasklane' }))

const status = computed(() => project.value && projectStatus(project.value.status))
const overdue = computed(() => project.value && isOverdue(project.value))
const columns = computed(() => TASK_COLUMNS.map(col => ({
  ...col,
  tasks: tasks.value.filter(t => t.status === col.value),
})))

// Edit
const showEdit = ref(false)
function onSaved(updated) {
  project.value = updated
  showEdit.value = false
}

// Delete
const showDelete = ref(false)
const deleting = ref(false)
const deleteError = ref('')
async function confirmDelete() {
  deleting.value = true
  deleteError.value = ''
  try {
    await request(`/projects/${project.value.id}`, { method: 'DELETE' })
    showDelete.value = false
    await navigateTo('/projects')
  } catch (e) {
    deleteError.value = e?.data?.message || 'Could not delete the project.'
  } finally {
    deleting.value = false
  }
}
</script>

<template>
  <div class="p-6 lg:px-10 space-y-6">
    <NuxtLink to="/projects" class="inline-flex items-center gap-1 text-sm text-muted hover:text-fg transition-colors">
      <span class="material-symbols-outlined text-[18px]">arrow_back</span>
      Projects
    </NuxtLink>

    <!-- Not found / not allowed / failed -->
    <div v-if="error" class="flex flex-col items-center gap-3 rounded-xl border border-border bg-surface p-12 text-center">
      <span class="material-symbols-outlined text-4xl text-muted">{{ [403, 404].includes(error.statusCode) ? 'folder_off' : 'cloud_off' }}</span>
      <p class="text-lg font-semibold text-fg">
        {{ [403, 404].includes(error.statusCode) ? "This project doesn't exist or you're not a member." : "Couldn't load this project." }}
      </p>
      <div class="flex gap-3">
        <button v-if="![403, 404].includes(error.statusCode)" class="btn-secondary" @click="refresh()">Try again</button>
        <NuxtLink to="/projects" class="btn-secondary">Back to projects</NuxtLink>
      </div>
    </div>

    <div v-else-if="!project" class="space-y-4">
      <div class="h-10 w-72 animate-pulse rounded-lg bg-surface"></div>
      <div class="h-28 animate-pulse rounded-xl bg-surface"></div>
    </div>

    <template v-else>
      <!-- Header -->
      <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
        <div class="flex items-start gap-4 min-w-0">
          <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-accent/10 font-mono text-sm font-bold text-accent-fg">{{ project.key }}</span>
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
              <h1 class="text-2xl sm:text-3xl font-bold text-fg tracking-tight break-words">{{ project.name }}</h1>
              <span :class="['rounded-md border px-2 py-0.5 text-xs font-semibold', TONE_CLASSES[status.tone].soft]">{{ status.label }}</span>
            </div>
            <p class="mt-1 text-muted whitespace-pre-line">{{ project.description || 'No description.' }}</p>
          </div>
        </div>
        <div v-if="project.can.update || project.can.delete" class="flex shrink-0 gap-2">
          <button v-if="project.can.update" class="btn-secondary" @click="showEdit = true">
            <span class="material-symbols-outlined text-[18px]">edit</span>
            Edit
          </button>
          <button v-if="project.can.delete" class="btn-secondary !text-danger hover:!bg-danger/10" @click="showDelete = true">
            <span class="material-symbols-outlined text-[18px]">delete</span>
            Delete
          </button>
        </div>
      </div>

      <!-- Facts -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-xl border border-border bg-surface p-4">
          <p class="text-xs text-muted">Progress</p>
          <p class="mt-1 text-2xl font-bold text-fg">{{ project.progress }}%</p>
          <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-surface-2">
            <div class="h-full rounded-full bg-accent" :style="{ width: project.progress + '%' }"></div>
          </div>
        </div>
        <div class="rounded-xl border border-border bg-surface p-4">
          <p class="text-xs text-muted">Tasks</p>
          <p class="mt-1 text-2xl font-bold text-fg">{{ project.tasks_total }}</p>
          <p class="text-xs text-muted">{{ project.tasks_done }} done</p>
        </div>
        <div class="rounded-xl border border-border bg-surface p-4">
          <p class="text-xs text-muted">Due date</p>
          <p :class="['mt-1 text-lg font-bold', overdue ? 'text-danger' : 'text-fg']">{{ formatDate(project.due_date) ?? '—' }}</p>
          <p class="text-xs text-muted">{{ overdue ? 'Overdue' : project.start_date ? `Started ${formatDate(project.start_date)}` : 'No start date' }}</p>
        </div>
        <div class="rounded-xl border border-border bg-surface p-4">
          <p class="text-xs text-muted">Members</p>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <span
              v-for="m in project.members"
              :key="m.id"
              :title="`${m.name}${m.role === 'owner' ? ' (owner)' : ''}`"
              :class="['flex size-8 items-center justify-center rounded-full text-[11px] font-semibold', m.role === 'owner' ? 'bg-accent text-white' : 'bg-surface-2 text-fg']"
            >{{ initials(m.name) }}</span>
          </div>
        </div>
      </div>

      <!-- Tasks by column -->
      <section aria-labelledby="tasks-heading" class="space-y-3">
        <h2 id="tasks-heading" class="text-lg font-bold text-fg">Tasks</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
          <div v-for="col in columns" :key="col.value" class="flex flex-col gap-3 rounded-xl border border-border bg-surface/50 p-3">
            <div class="flex items-center justify-between px-1">
              <span class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-muted">
                <span :class="['size-2 rounded-full', TONE_CLASSES[col.tone].dot]"></span>
                {{ col.label }}
              </span>
              <span class="rounded-full bg-surface-2 px-2 text-xs text-muted">{{ col.tasks.length }}</span>
            </div>
            <div v-if="tasksPending && !tasks.length" class="h-20 animate-pulse rounded-lg bg-surface"></div>
            <p v-else-if="!col.tasks.length" class="rounded-lg border border-dashed border-border py-6 text-center text-xs text-muted">No tasks</p>
            <article v-for="task in col.tasks" :key="task.id" class="flex flex-col gap-2 rounded-lg border border-border bg-surface p-3">
              <div class="flex items-center justify-between gap-2">
                <span class="font-mono text-[11px] font-semibold text-accent-fg">{{ task.code }}</span>
                <span :class="['rounded border px-1.5 text-[10px] font-semibold capitalize', TONE_CLASSES[PRIORITY_TONES[task.priority] ?? 'muted'].soft]">{{ task.priority }}</span>
              </div>
              <p class="text-sm font-medium leading-snug text-fg">{{ task.title }}</p>
              <div class="flex items-center justify-between gap-2 text-xs text-muted">
                <span class="flex items-center gap-1.5 min-w-0">
                  <span class="flex size-5 shrink-0 items-center justify-center rounded-full bg-surface-2 text-[9px] font-semibold text-fg">{{ initials(task.assignee?.name) }}</span>
                  <span class="truncate">{{ task.assignee?.name ?? 'Unassigned' }}</span>
                </span>
                <span v-if="task.due_date" class="shrink-0 font-mono">{{ task.due_date }}</span>
              </div>
            </article>
          </div>
        </div>
      </section>

      <ProjectFormModal :open="showEdit" :project="project" @close="showEdit = false" @saved="onSaved" />

      <AppModal :open="showDelete" title="Delete project?" :persistent="deleting" @close="showDelete = false">
        <p class="text-sm text-muted">
          <span class="font-semibold text-fg">{{ project.name }}</span> and its {{ project.tasks_total }}
          {{ project.tasks_total === 1 ? 'task' : 'tasks' }} will be deleted for everyone. This can't be undone.
        </p>
        <p v-if="deleteError" class="mt-3 text-sm text-danger">{{ deleteError }}</p>
        <div class="mt-6 flex justify-end gap-3">
          <button class="btn-secondary" :disabled="deleting" @click="showDelete = false">Cancel</button>
          <button class="btn-primary !py-2.5 !bg-danger hover:!bg-danger/90 !shadow-danger/25" :disabled="deleting" @click="confirmDelete">
            {{ deleting ? 'Deleting…' : 'Delete project' }}
          </button>
        </div>
      </AppModal>
    </template>
  </div>
</template>
