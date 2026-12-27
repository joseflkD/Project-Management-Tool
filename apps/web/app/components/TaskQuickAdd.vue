<!--
  Add a task right in the list: a title, when it's due and, with several
  `projects`, which one it's for. Open from the start while there's little to
  do. Emits `added` with the new task; the cursor stays here, ready for the
  next one. `details` asks for the full form with what's typed so far.
  `assignee` is who it's for: null for nobody, or leave it out and the API
  decides (yours if you're alone on the project).
-->
<script setup>
const props = defineProps({
  projects:   { type: Array, required: true }, // [{ id, name }]
  today:      { type: String, required: true },
  assignee:   { type: Object, default: undefined }, // { id, name }
  closable:   { type: Boolean, default: false },
})
const emit = defineEmits(['added', 'details', 'close'])
const { request } = useApi()
const { user } = useAuth()
const lastProject = useLastProject()

const WHEN = [
  { value: 0,    label: 'Today' },
  { value: 1,    label: 'Tomorrow' },
  { value: 7,    label: 'In a week' },
  { value: null, label: 'No date' },
]
const title = ref('')
const when = ref(0)
const projectId = ref(props.projects[0]?.id)
watch(() => props.projects, (list) => { if (!list.some(p => p.id === projectId.value)) projectId.value = list[0]?.id })
const saving = ref(false)
const error = ref('')
const input = ref(null)
const id = useId()
const dueDate = computed(() => when.value === null ? '' : shiftDay(props.today, when.value))

onMounted(() => {
  projectId.value = lastProject.pick(props.projects)
  if (props.closable) input.value?.focus()
})

async function add() {
  if (!title.value.trim() || saving.value) return
  saving.value = true
  error.value = ''
  try {
    const task = await request(`/projects/${projectId.value}/tasks`, {
      method: 'POST',
      body: {
        title: title.value.trim(),
        due_date: dueDate.value || null,
        ...(props.assignee !== undefined && { assignee_id: props.assignee?.id ?? null }),
      },
    })
    title.value = ''
    lastProject.remember(projectId.value)
    emit('added', task)
    input.value?.focus()
  } catch (e) {
    const problems = validationErrors(e)
    error.value = problems.assignee_id
      ? `${props.assignee?.name} can't be given tasks in ${props.projects.find(p => p.id === projectId.value)?.name}.${props.projects.length > 1 ? ' Pick another project.' : ''}`
      : problems.title ?? "Couldn't add the task. Please try again."
  } finally {
    saving.value = false
  }
}
function details() {
  emit('details', { title: title.value.trim(), dueDate: dueDate.value, project: props.projects.find(p => p.id === projectId.value) })
}
</script>

<template>
  <form class="text-fg" @submit.prevent="add" @keydown.esc="closable && emit('close')">
    <label :for="id" class="text-lg font-[650] leading-tight">What needs doing?<span v-if="assignee" class="ml-2 text-sm font-normal text-muted">For {{ assignee.id === user?.id ? 'you' : assignee.name }}</span></label>
    <div class="mt-2.5 flex gap-2">
      <input :id="id" ref="input" v-model="title" type="text" maxlength="255" autocomplete="off" class="field-input min-w-0 flex-1" :aria-describedby="error ? `${id}-error` : undefined" />
      <button type="submit" class="btn-primary shrink-0" :disabled="saving || !title.trim()">{{ saving ? 'Adding…' : 'Add' }}</button>
    </div>
    <div class="mt-2.5 flex flex-wrap items-center gap-2">
      <select v-model="when" class="field-input filter" aria-label="Due">
        <option v-for="w in WHEN" :key="w.label" :value="w.value">{{ w.label }}</option>
      </select>
      <select v-if="projects.length > 1" v-model="projectId" class="field-input filter" aria-label="Project">
        <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
      </select>
      <button type="button" class="link-button" @click="details">More details</button>
      <button v-if="closable" type="button" class="link-button" @click="emit('close')">Close</button>
    </div>
    <p v-if="error" :id="`${id}-error`" role="alert" class="mt-2 text-sm text-danger">{{ error }}</p>
  </form>
</template>
