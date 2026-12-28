<!--
  Pick a task's labels from its project's, add a new one on the spot, or
  switch to "Edit labels" and pick one to rename or recolor.
  v-model is the chosen label ids; `labels` the project's labels. Emits
  `saved` with a new or changed label so the parent can put it in its list.
-->
<script setup>
const model = defineModel({ type: Array, default: () => [] })
const props = defineProps({
  projectId: { type: Number, default: null },
  labels:    { type: Array, default: () => [] },
  disabled:  { type: Boolean, default: false },
})
const emit = defineEmits(['saved'])

const { request } = useApi()
const editing = ref(false) // picking one to change, rather than for the task
const form = ref(null)     // null, 'new', or the id of the label being changed
const editButton = ref(null)
const newButton = ref(null)
const name = ref('')
const color = ref('blue')
const error = ref('')
const saving = ref(false)

const atMax = computed(() => model.value.length >= LABEL_MAX_PER_TASK)

function pick(l) {
  if (editing.value) return openForm(l)
  const id = l.id
  if (model.value.includes(id)) model.value = model.value.filter(x => x !== id)
  else if (!atMax.value) model.value = [...model.value, id]
}

// To add a label, or change the one given
function openForm(label = null) {
  form.value = label?.id ?? 'new'
  error.value = ''
  name.value = label?.name ?? ''
  // A new one gets a color not used yet, so it looks different
  color.value = label?.color ?? LABEL_COLORS.find(c => c.value !== 'gray' && !props.labels.some(l => l.color === c.value))?.value ?? 'blue'
  nextTick(() => {
    const input = document.getElementById('label-form-name')
    input?.focus()
    if (label) input?.select()
  })
}
function closeForm() {
  form.value = null
  nextTick(() => (editing.value ? editButton : newButton).value?.focus())
}
function toggleEditing() {
  editing.value = !editing.value
  form.value = null
}
// Another project, or a label deleted meanwhile
watch(() => [props.projectId, props.labels.length], () => {
  if (!props.labels.length) editing.value = false
  if (typeof form.value === 'number' && !props.labels.some(l => l.id === form.value)) form.value = null
})

async function save() {
  if (!name.value.trim() || saving.value) return
  saving.value = true
  error.value = ''
  try {
    const isNew = form.value === 'new'
    const label = await request(isNew ? `/projects/${props.projectId}/labels` : `/labels/${form.value}`, { method: isNew ? 'POST' : 'PATCH', body: { name: name.value, color: color.value } })
    emit('saved', label)
    if (isNew && !atMax.value) model.value = [...model.value, label.id]
    closeForm()
  } catch (e) {
    error.value = validationErrors(e).name || validationErrors(e).color || (e?.statusCode === 404 ? 'This label was deleted.' : "Couldn't save the label. Please try again.")
  } finally {
    saving.value = false
  }
}

function onNameKeydown(e) {
  if (e.key === 'Enter') { e.preventDefault(); save() }
  if (e.key === 'Escape') { e.stopPropagation(); closeForm() }
}
</script>

<template>
  <div role="group" aria-labelledby="task-labels-label" class="flex flex-col gap-1.5">
    <span id="task-labels-label" class="field-label">Labels <span class="text-muted font-normal">(optional)</span></span>
    <div class="flex flex-wrap items-center gap-1.5">
      <button
        v-for="l in labels" :key="l.id" type="button"
        :aria-pressed="editing ? undefined : model.includes(l.id)"
        :aria-label="editing ? `Edit ${l.name}` : undefined"
        :disabled="disabled || saving || (!editing && !model.includes(l.id) && atMax)"
        :class="[
          'inline-flex min-h-8 items-center gap-1 rounded-full px-3 text-xs font-semibold transition disabled:opacity-50',
          labelColor(l.color).chip,
          (editing ? form === l.id : model.includes(l.id)) ? 'ring-2 ring-current' : !editing && 'opacity-60 hover:opacity-100',
        ]"
        @click="pick(l)"
      >
        <span v-if="editing || model.includes(l.id)" class="material-symbols-outlined text-[14px]" aria-hidden="true">{{ editing ? 'edit' : 'check' }}</span>
        {{ l.name }}
      </button>
      <button
        v-if="!editing && form !== 'new' && projectId" ref="newButton" type="button"
        class="inline-flex min-h-8 items-center gap-1 rounded-full border border-dashed border-border px-3 text-xs font-medium text-muted hover:border-accent/50 hover:text-fg disabled:opacity-50"
        :disabled="disabled"
        @click="openForm()"
      >
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
        New label
      </button>
      <button
        v-if="labels.length && projectId && form !== 'new'" ref="editButton" type="button"
        class="inline-flex min-h-8 items-center gap-1 rounded-full border border-dashed border-border px-3 text-xs font-medium text-muted hover:border-accent/50 hover:text-fg disabled:opacity-50"
        :disabled="disabled || saving"
        @click="toggleEditing"
      >
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ editing ? 'check' : 'edit' }}</span>
        {{ editing ? 'Done editing' : 'Edit labels' }}
      </button>
    </div>
    <p v-if="editing" role="status" class="text-xs text-muted">Choose a label to rename or recolor it. It changes on every task that has it.</p>
    <p v-else-if="atMax" class="text-xs text-muted">A task can have up to {{ LABEL_MAX_PER_TASK }} labels.</p>

    <div v-if="form" class="mt-1 flex flex-col gap-2 rounded-lg border border-border p-3">
      <div class="flex flex-col gap-1.5">
        <label for="label-form-name" class="text-xs font-medium text-fg">{{ form === 'new' ? 'New label' : 'Label name' }}</label>
        <input id="label-form-name" v-model="name" type="text" maxlength="30" class="field-input !py-2 text-sm" placeholder="For example: Design, Blocked, Backend" @keydown="onNameKeydown" />
      </div>
      <LabelColorPicker v-model="color" name="label-form-color" />
      <p v-if="error" role="alert" class="text-xs text-danger">{{ error }}</p>
      <div class="flex gap-2">
        <button type="button" class="btn-primary !px-3 !py-1.5 text-sm" :disabled="saving || !name.trim()" @click="save">{{ saving ? 'Saving…' : form === 'new' ? 'Add label' : 'Save label' }}</button>
        <button type="button" class="btn-secondary !px-3 !py-1.5 text-sm" :disabled="saving" @click="closeForm">Cancel</button>
      </div>
    </div>
  </div>
</template>
