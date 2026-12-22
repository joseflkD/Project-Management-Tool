<!--
  Create or edit a project. Pass `project` to edit; leave it null to create.
  Emits `saved` with the project the API returns.
-->
<script setup>
const props = defineProps({
  open:    { type: Boolean, default: false },
  project: { type: Object, default: null },
})
const emit = defineEmits(['close', 'saved'])

const { request } = useApi()

const isEdit = computed(() => !!props.project)
const empty = () => ({ name: '', key: '', description: '', color: '', status: 'active', start_date: '', due_date: '' })
const form = reactive(empty())
const errors = ref({})
const saving = ref(false)
const generalError = ref('')

// Reset the form each time the dialog opens
watch(() => props.open, (open) => {
  if (!open) return
  Object.assign(form, empty(), props.project ? {
    name: props.project.name,
    key: props.project.key,
    description: props.project.description ?? '',
    color: props.project.color,
    status: props.project.status,
    start_date: props.project.start_date ?? '',
    due_date: props.project.due_date ?? '',
  } : {})
  errors.value = {}
  generalError.value = ''
}, { immediate: true })

// Same rule as the API: initials of up to four words, or the first three letters
const suggestedKey = computed(() => {
  const words = form.name.normalize('NFKD').replace(/[^\w\s]/g, ' ').split(/[\s_]+/).filter(Boolean)
  const base = words.length > 1 ? words.slice(0, 4).map(w => w[0]).join('') : (words[0] ?? '').slice(0, 3)
  return base.replace(/^\d+/, '').toUpperCase()
})

async function submit() {
  saving.value = true
  errors.value = {}
  generalError.value = ''
  const body = {
    name: form.name.trim(),
    description: form.description.trim() || null,
    start_date: form.start_date || null,
    due_date: form.due_date || null,
  }
  if (form.key.trim()) body.key = form.key.trim()
  if (form.color) body.color = form.color
  if (isEdit.value) body.status = form.status

  try {
    const saved = await request(isEdit.value ? `/projects/${props.project.id}` : '/projects', {
      method: isEdit.value ? 'PATCH' : 'POST',
      body,
    })
    emit('saved', saved)
  } catch (e) {
    errors.value = validationErrors(e)
    if (!Object.keys(errors.value).length) {
      generalError.value = e?.data?.message || 'Something went wrong. Please try again.'
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppModal :open="open" :title="isEdit ? 'Edit project' : 'New project'" :persistent="saving" @close="emit('close')">
    <form class="flex flex-col gap-4" novalidate @submit.prevent="submit">
      <div class="flex flex-col gap-1.5">
        <label for="project-name" class="field-label">Name</label>
        <input id="project-name" v-model="form.name" type="text" class="field-input" placeholder="e.g. Mobile App" maxlength="255" required />
        <p v-if="errors.name" class="text-xs text-danger">{{ errors.name }}</p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-[8rem_1fr] gap-4">
        <div class="flex flex-col gap-1.5">
          <label for="project-key" class="field-label">Key</label>
          <input
            id="project-key"
            v-model="form.key"
            type="text"
            class="field-input uppercase font-mono"
            :placeholder="suggestedKey || 'KEY'"
            maxlength="10"
            autocapitalize="characters"
          />
        </div>
        <p class="text-xs text-muted sm:pt-8">
          Prefix for task IDs, like <span class="font-mono text-fg">{{ (form.key || suggestedKey || 'KEY').toUpperCase() }}-12</span>.
          <template v-if="!isEdit">Leave empty to use the suggestion.</template>
          <template v-else>Changing it renames every task ID in this project.</template>
        </p>
        <p v-if="errors.key" class="text-xs text-danger sm:col-span-2 -mt-2">{{ errors.key }}</p>
      </div>

      <div class="flex flex-col gap-1.5">
        <label for="project-description" class="field-label">Description <span class="text-muted font-normal">(optional)</span></label>
        <textarea id="project-description" v-model="form.description" rows="3" class="field-input resize-y" maxlength="5000" placeholder="What is this project about?"></textarea>
        <p v-if="errors.description" class="text-xs text-danger">{{ errors.description }}</p>
      </div>

      <div class="flex flex-col gap-2">
        <span class="field-label">Color</span>
        <ProjectColorPicker v-model="form.color" />
        <p v-if="errors.color" class="text-xs text-danger">{{ errors.color }}</p>
        <p v-else-if="!isEdit && !form.color" class="text-xs text-muted">Leave it, and we'll pick one you're not using much.</p>
      </div>

      <div v-if="isEdit" class="flex flex-col gap-1.5">
        <label for="project-status" class="field-label">Status</label>
        <select id="project-status" v-model="form.status" class="field-input">
          <option v-for="s in PROJECT_STATUSES" :key="s.value" :value="s.value">{{ s.label }}</option>
        </select>
        <p v-if="errors.status" class="text-xs text-danger">{{ errors.status }}</p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="flex flex-col gap-1.5">
          <label for="project-start" class="field-label">Start date</label>
          <input id="project-start" v-model="form.start_date" type="date" class="field-input" />
          <p v-if="errors.start_date" class="text-xs text-danger">{{ errors.start_date }}</p>
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="project-due" class="field-label">Due date</label>
          <input id="project-due" v-model="form.due_date" type="date" class="field-input" :min="form.start_date || undefined" />
          <p v-if="errors.due_date" class="text-xs text-danger">{{ errors.due_date }}</p>
        </div>
      </div>

      <p v-if="generalError" class="rounded-lg border border-danger/30 bg-danger/10 px-3 py-2 text-sm text-danger">{{ generalError }}</p>

      <div class="flex justify-end gap-3 pt-2">
        <button type="button" class="btn-secondary" :disabled="saving" @click="emit('close')">Cancel</button>
        <button type="submit" class="btn-primary !py-2.5" :disabled="saving || !form.name.trim()">
          <span v-if="saving" class="material-symbols-outlined animate-spin text-[18px]" aria-hidden="true">progress_activity</span>
          {{ saving ? 'Saving…' : isEdit ? 'Save changes' : 'Create project' }}
        </button>
      </div>
    </form>
  </AppModal>
</template>
