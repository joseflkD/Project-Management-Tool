<!--
  Create or edit a task.
  - Edit: pass `task` (it is reloaded for the latest details).
  - Create in a project: pass `project` (with its members) and optionally
    `defaultStatus` for the column it was opened from.
  - Create anywhere: pass neither, and pick the project in the form.
  - When creating, `defaultTitle` and `defaultDueDate` ("YYYY-MM-DD") fill those in
    and `assignToMe` or `defaultAssigneeId` says who it's for.
  Files can be added either way; when creating, they upload once the task
  exists. An existing task also shows its comments, below the form. Emits `saved` and `deleted` with the task.
-->
<script setup>
const props = defineProps({
  open:          { type: Boolean, default: false },
  task:          { type: Object, default: null },
  project:       { type: Object, default: null },
  defaultStatus: { type: String, default: 'todo' },
  defaultTitle:  { type: String, default: '' },
  defaultDueDate: { type: String, default: '' },
  assignToMe:    { type: Boolean, default: false },
  defaultAssigneeId: { type: Number, default: null },
})
const emit = defineEmits(['close', 'saved', 'deleted'])

const { request } = useApi()
const { user } = useAuth()
const lastProject = useLastProject()
const firstAssignee = () => props.defaultAssigneeId ?? (props.assignToMe ? user.value?.id : null) ?? ''

const TYPES = [
  { value: 'task',    label: 'Task' },
  { value: 'bug',     label: 'Bug' },
  { value: 'feature', label: 'Feature' },
]
const PRIORITIES = [
  { value: 'low',    label: 'Low' },
  { value: 'medium', label: 'Medium' },
  { value: 'high',   label: 'High' },
  { value: 'urgent', label: 'Urgent' },
]

const isEdit = computed(() => !!props.task)
const empty = () => ({
  project_id: '', title: '', description: '', type: 'task', status: 'todo',
  priority: 'medium', assignee_id: '', due_date: '', story_points: '', label_ids: [],
})
const form = reactive(empty())
const loaded = ref(null)      // the task as the API returned it (edit)
const projects = ref([])      // choices when no project was given
const members = ref([])
const labels = ref([])        // the project's labels
const loading = ref(false)
const loadError = ref('')
const saving = ref(false)
const deleting = ref(false)
const confirmingDelete = ref(false)
const errors = ref({})
const generalError = ref('')
const uploading = ref(false)
const savingSteps = ref(false)   // a new task's checklist being saved
const busy = computed(() => saving.value || deleting.value || uploading.value || savingSteps.value)
const checklist = ref(null)      // the TaskChecklist component
const files = ref(null)          // the TaskAttachments component
const created = ref(null)        // a new task whose files didn't all upload: the dialog now edits it
const extrasChanged = ref(false) // files or comments changed: the page behind needs refreshing
const openCount = ref(0)         // a fresh file list each time the dialog opens
const taskId = computed(() => props.task?.id ?? created.value?.id ?? null)
let assumedMe = false            // see assignIfAlone

watch(() => props.open, (open) => {
  if (!open) return
  assumedMe = false
  Object.assign(form, empty())
  if (!props.task) form.title = props.defaultTitle
  loaded.value = null
  projects.value = []
  members.value = []
  labels.value = []
  errors.value = {}
  generalError.value = ''
  loadError.value = ''
  confirmingDelete.value = false
  created.value = null
  extrasChanged.value = false
  uploading.value = false
  savingSteps.value = false
  openCount.value++
  load()
}, { immediate: true })

async function load() {
  loading.value = true
  try {
    if (props.task) {
      const t = await request(`/tasks/${props.task.id}`)
      loaded.value = t
      Object.assign(form, {
        project_id: t.project.id,
        title: t.title,
        description: t.description ?? '',
        type: t.type,
        status: t.status,
        priority: t.priority,
        assignee_id: t.assignee?.id ?? '',
        due_date: t.due_on ?? '',
        story_points: t.story_points ?? '',
        label_ids: (t.labels ?? []).map(l => l.id),
      })
      ;[members.value, labels.value] = await Promise.all([
        props.project?.id === t.project.id && props.project.members
          ? props.project.members
          : request(`/projects/${t.project.id}`).then(p => p.members),
        request(`/projects/${t.project.id}/labels`),
      ])
    } else if (props.project) {
      form.project_id = props.project.id
      form.status = props.defaultStatus
      form.due_date = props.defaultDueDate
      ;[members.value, labels.value] = await Promise.all([
        props.project.members ?? request(`/projects/${props.project.id}`).then(p => p.members),
        request(`/projects/${props.project.id}/labels`),
      ])
      if (assignable.value.some(m => m.id === firstAssignee())) form.assignee_id = firstAssignee()
      assignIfAlone()
    } else {
      projects.value = (await request('/projects')).filter(p => p.status !== 'archived' && canAddTasks(p))
      form.project_id = lastProject.pick(projects.value) ?? ''
      form.due_date = props.defaultDueDate
      form.assignee_id = firstAssignee()
    }
  } catch (e) {
    loadError.value = [403, 404].includes(e?.statusCode)
      ? "This task doesn't exist any more, or you're not on its project."
      : "Couldn't load the task. Please try again."
  } finally {
    loading.value = false
  }
  // The form appears only now, after the dialog opened: put the cursor in it
  await nextTick()
  if (props.open) document.getElementById('task-title')?.focus()
}

// On a project with only you on it, a new task starts out yours. Switching to
// a project with more people takes that back.
function assignIfAlone() {
  if (isEdit.value || !user.value) return
  const alone = members.value.length === 1 && members.value[0].id === user.value.id
  if (alone && !form.assignee_id) {
    form.assignee_id = user.value.id
    assumedMe = true
  } else if (!alone && assumedMe) {
    if (Number(form.assignee_id) === user.value.id) form.assignee_id = ''
    assumedMe = false
  }
}

// Picking a project (create anywhere) changes who can be assigned and the labels
watch(() => form.project_id, async (id) => {
  if (!projects.value.length) return
  members.value = projects.value.find(p => p.id === Number(id))?.members ?? []
  if (form.assignee_id && !assignable.value.some(m => m.id === Number(form.assignee_id))) form.assignee_id = ''
  assignIfAlone()
  form.label_ids = []
  labels.value = []
  if (id) labels.value = await request(`/projects/${id}/labels`).catch(() => [])
})
// "label_ids" itself, or one of them ("label_ids.0")
const labelError = computed(() => Object.entries(errors.value).find(([k]) => k.startsWith('label_ids'))?.[1])
// New, or renamed or recolored
function onLabelSaved(label) {
  labels.value = [...labels.value.filter(l => l.id !== label.id), label].sort((a, b) => a.name.localeCompare(b.name))
  extrasChanged.value = true // the board's label filter needs it
}

// Whoever has it already stays a choice
const assignable = computed(() => members.value.filter(m => canTakeTasks(m) || m.id === loaded.value?.assignee?.id))
const canAssignToMe = computed(() => user.value && assignable.value.some(m => m.id === user.value.id) && Number(form.assignee_id) !== user.value.id)
const canDelete = computed(() => isEdit.value && loaded.value?.can?.delete)

async function submit() {
  saving.value = true
  errors.value = {}
  generalError.value = ''
  const body = {
    title: form.title.trim(),
    description: form.description.trim() || null,
    type: form.type,
    status: form.status,
    priority: form.priority,
    assignee_id: form.assignee_id ? Number(form.assignee_id) : null,
    due_date: form.due_date || null,
    story_points: form.story_points === '' || form.story_points === null ? null : Number(form.story_points),
    label_ids: form.label_ids,
  }
  try {
    if (taskId.value) {
      emit('saved', await request(`/tasks/${taskId.value}`, { method: 'PATCH', body }))
      return
    }
    const saved = await request(`/projects/${form.project_id}/tasks`, { method: 'POST', body })
    lastProject.remember(Number(form.project_id))
    // Now the checklist and the files can be saved to it
    if (checklist.value?.hasQueued || files.value?.hasQueued) {
      created.value = saved
      saving.value = false
      const problems = []
      if (checklist.value?.hasQueued) {
        const n = await checklist.value.saveQueued(saved.id)
        if (n) problems.push(n === 1 ? 'a checklist step' : `${n} checklist steps`)
      }
      if (files.value?.hasQueued) {
        const n = await files.value.uploadQueued(saved.id)
        if (n) problems.push(n === 1 ? 'a file' : `${n} files`)
      }
      if (problems.length) {
        generalError.value = `The task was created, but ${problems.join(' and ')} couldn't be added. See above.`
        return
      }
    }
    emit('saved', saved)
  } catch (e) {
    errors.value = validationErrors(e)
    if (!Object.keys(errors.value).length) {
      generalError.value = e?.statusCode === 403
        ? "You can't add or change tasks in this project."
        : e?.data?.message || 'Something went wrong. Please try again.'
    }
  } finally {
    saving.value = false
  }
}

// Closing after files changed, or after creating a task, still refreshes the page
function close() {
  if (created.value || extrasChanged.value) emit('saved', created.value ?? loaded.value)
  else emit('close')
}

async function remove() {
  deleting.value = true
  generalError.value = ''
  try {
    await request(`/tasks/${props.task.id}`, { method: 'DELETE' })
    emit('deleted', props.task)
  } catch (e) {
    generalError.value = e?.statusCode === 403 ? "You can't delete this task." : 'Could not delete the task. Please try again.'
    confirmingDelete.value = false
  } finally {
    deleting.value = false
  }
}
</script>

<template>
  <AppModal :open="open" :title="isEdit ? (loaded?.code ?? task.code) : (created?.code ?? 'New task')" :persistent="busy" wide @close="close">
    <div v-if="loading" class="space-y-4" aria-busy="true">
      <div class="h-10 animate-pulse rounded-lg bg-surface-2"></div>
      <div class="h-24 animate-pulse rounded-lg bg-surface-2"></div>
      <div class="h-10 animate-pulse rounded-lg bg-surface-2"></div>
    </div>

    <div v-else-if="loadError" class="flex flex-col items-center gap-3 py-6 text-center">
      <span class="material-symbols-outlined text-4xl text-muted" aria-hidden="true">error</span>
      <p class="text-fg">{{ loadError }}</p>
      <button class="btn-secondary" @click="close">Close</button>
    </div>

    <div v-else-if="!isEdit && !project && !projects.length" class="flex flex-col items-center gap-3 py-6 text-center">
      <span class="material-symbols-outlined text-4xl text-muted" aria-hidden="true">folder_open</span>
      <p class="text-fg">Create a project first, then add tasks to it.</p>
      <NuxtLink to="/projects?new=1" class="btn-primary !py-2.5" @click="emit('close')">New project</NuxtLink>
    </div>

    <form v-else class="flex flex-col gap-4" novalidate @submit.prevent="submit">
      <p v-if="isEdit && loaded" class="-mt-2 text-xs text-muted">
        In <NuxtLink :to="`/projects/${loaded.project.id}`" class="hover:text-fg hover:underline" @click="emit('close')">{{ loaded.project.name }}</NuxtLink>
        <template v-if="loaded.reporter"> · Created by {{ loaded.reporter.name }}</template>
        <template v-if="loaded.created_at"> on {{ shortDate(loaded.created_at) }}</template>
      </p>

      <div v-if="projects.length" class="flex flex-col gap-1.5">
        <label for="task-project" class="field-label">Project</label>
        <select id="task-project" v-model.number="form.project_id" class="field-input">
          <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }} ({{ p.key }})</option>
        </select>
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="task-title" class="field-label">Title</label>
        <input id="task-title" v-model="form.title" type="text" class="field-input" placeholder="What needs doing?" maxlength="255" required />
        <p v-if="errors.title" class="text-xs text-danger">{{ errors.title }}</p>
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="task-description" class="field-label">Description <span class="text-muted font-normal">(optional)</span></label>
        <textarea id="task-description" v-model="form.description" rows="4" class="field-input resize-y" maxlength="10000" placeholder="Details, steps to reproduce, links…"></textarea>
        <p v-if="errors.description" class="text-xs text-danger">{{ errors.description }}</p>
      </div>

      <TaskChecklist
        ref="checklist"
        :key="openCount"
        :task-id="taskId"
        :items="loaded?.checklist ?? []"
        :disabled="saving || deleting || savingSteps"
        @busy="savingSteps = $event"
        @changed="extrasChanged = true"
      />

      <TaskLabelPicker
        v-model="form.label_ids"
        :project-id="Number(form.project_id) || null"
        :labels="labels"
        :disabled="busy"
        @saved="onLabelSaved"
      />
      <p v-if="labelError" class="-mt-2 text-xs text-danger">{{ labelError }}</p>

      <TaskAttachments
        ref="files"
        :key="openCount"
        :task-id="taskId"
        :attachments="loaded?.attachments ?? []"
        :disabled="saving || deleting"
        @busy="uploading = $event"
        @changed="extrasChanged = true"
      />

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="flex flex-col gap-1.5">
          <label for="task-status" class="field-label">Status</label>
          <select id="task-status" v-model="form.status" class="field-input">
            <option v-for="s in TASK_COLUMNS" :key="s.value" :value="s.value">{{ s.label }}</option>
          </select>
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="task-priority" class="field-label">Priority</label>
          <select id="task-priority" v-model="form.priority" class="field-input">
            <option v-for="p in PRIORITIES" :key="p.value" :value="p.value">{{ p.label }}</option>
          </select>
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="task-type" class="field-label">Type</label>
          <select id="task-type" v-model="form.type" class="field-input">
            <option v-for="t in TYPES" :key="t.value" :value="t.value">{{ t.label }}</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="flex flex-col gap-1.5">
          <div class="flex items-baseline justify-between gap-2">
            <label for="task-assignee" class="field-label">Assignee</label>
            <button v-if="canAssignToMe" type="button" class="text-xs text-accent-fg hover:underline" @click="form.assignee_id = user.id">Assign to me</button>
          </div>
          <select id="task-assignee" v-model="form.assignee_id" class="field-input">
            <option value="">Unassigned</option>
            <option v-for="m in assignable" :key="m.id" :value="m.id">{{ m.name }}</option>
          </select>
          <p v-if="errors.assignee_id" class="text-xs text-danger">{{ errors.assignee_id }}</p>
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="task-due" class="field-label">Due date</label>
          <input id="task-due" v-model="form.due_date" type="date" class="field-input" />
          <p v-if="errors.due_date" class="text-xs text-danger">{{ errors.due_date }}</p>
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="task-points" class="field-label">Story points</label>
          <input id="task-points" v-model="form.story_points" type="number" min="0" max="100" step="1" inputmode="numeric" class="field-input" placeholder="—" />
          <p v-if="errors.story_points" class="text-xs text-danger">{{ errors.story_points }}</p>
        </div>
      </div>

      <p v-if="errors.type || errors.status || errors.priority" class="text-xs text-danger">{{ errors.type || errors.status || errors.priority }}</p>
      <p v-if="generalError" role="alert" class="rounded-lg border border-danger/30 bg-danger/10 px-3 py-2 text-sm text-danger">{{ generalError }}</p>

      <div class="flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-3 pt-2">
        <div class="min-h-[2.5rem] flex items-center">
          <template v-if="canDelete">
            <button v-if="!confirmingDelete" type="button" class="flex items-center gap-1.5 text-sm text-danger hover:underline" :disabled="busy" @click="confirmingDelete = true">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
              Delete task
            </button>
            <span v-else class="flex flex-wrap items-center gap-2 text-sm">
              <span class="text-fg">Delete for everyone?</span>
              <button type="button" class="rounded-md bg-danger px-3 py-1.5 font-semibold text-bg hover:bg-danger/90 disabled:opacity-60" :disabled="busy" @click="remove">
                {{ deleting ? 'Deleting…' : 'Delete' }}
              </button>
              <button type="button" class="text-muted hover:text-fg" :disabled="busy" @click="confirmingDelete = false">Keep it</button>
            </span>
          </template>
        </div>
        <div class="flex justify-end gap-3">
          <button type="button" class="btn-secondary" :disabled="busy" @click="close">{{ created || extrasChanged ? 'Close' : 'Cancel' }}</button>
          <button type="submit" class="btn-primary !py-2.5" :disabled="busy || !form.title.trim() || !form.project_id">
            <span v-if="saving || savingSteps || (uploading && !isEdit)" class="material-symbols-outlined animate-spin text-[18px]" aria-hidden="true">progress_activity</span>
            {{ saving ? 'Saving…' : savingSteps ? 'Saving the checklist…' : uploading && !isEdit ? 'Uploading files…' : taskId ? 'Save changes' : 'Create task' }}
          </button>
        </div>
      </div>
    </form>

    <TaskComments
      v-if="isEdit && loaded && !loading && !loadError"
      :key="openCount"
      :task-id="task.id"
      class="mt-6 border-t border-border pt-5"
      @changed="extrasChanged = true"
    />
  </AppModal>
</template>
