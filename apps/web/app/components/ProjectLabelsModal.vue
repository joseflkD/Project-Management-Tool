<!--
  A project's labels: add, rename and recolor (anyone on the project),
  delete (the owner; it comes off every task). Emits `changed` after any
  change so the board can reload.
-->
<script setup>
const props = defineProps({
  open:      { type: Boolean, default: false },
  projectId: { type: Number, required: true },
  canDelete: { type: Boolean, default: false },
})
const emit = defineEmits(['close', 'changed'])

const { request } = useApi()
const labels = ref([])
const loading = ref(false)
const loadError = ref('')
const editing = reactive({ id: null, name: '', color: 'blue' })
const adding = reactive({ name: '', color: 'blue' })
const error = ref('')
const saving = ref(false)
const confirmingId = ref(null)
const changed = ref(false)

watch(() => props.open, async (open) => {
  if (!open) return
  Object.assign(editing, { id: null })
  Object.assign(adding, { name: '', color: 'blue' })
  error.value = ''
  confirmingId.value = null
  changed.value = false
  loading.value = true
  loadError.value = ''
  try {
    labels.value = await request(`/projects/${props.projectId}/labels`)
    adding.color = LABEL_COLORS.find(c => c.value !== 'gray' && !labels.value.some(l => l.color === c.value))?.value ?? 'blue'
  } catch {
    loadError.value = "Couldn't load the labels. Please try again."
  } finally {
    loading.value = false
  }
}, { immediate: true })

const sorted = list => [...list].sort((a, b) => a.name.localeCompare(b.name))
const problem = e => {
  const v = validationErrors(e)
  return v.name || v.color || (e?.statusCode === 403 ? "You can't change this project's labels." : 'Something went wrong. Please try again.')
}

async function add() {
  if (!adding.name.trim() || saving.value) return
  saving.value = true
  error.value = ''
  try {
    const label = await request(`/projects/${props.projectId}/labels`, { method: 'POST', body: { ...adding } })
    labels.value = sorted([...labels.value, label])
    adding.name = ''
    changed.value = true
  } catch (e) {
    error.value = problem(e)
  } finally {
    saving.value = false
  }
}

function startEdit(l) {
  Object.assign(editing, { id: l.id, name: l.name, color: l.color })
  error.value = ''
  confirmingId.value = null
  nextTick(() => document.getElementById(`label-name-${l.id}`)?.focus())
}

async function save() {
  if (!editing.name.trim() || saving.value) return
  saving.value = true
  error.value = ''
  try {
    const label = await request(`/labels/${editing.id}`, { method: 'PATCH', body: { name: editing.name, color: editing.color } })
    labels.value = sorted(labels.value.map(l => (l.id === label.id ? label : l)))
    editing.id = null
    changed.value = true
  } catch (e) {
    error.value = problem(e)
  } finally {
    saving.value = false
  }
}

async function remove(l) {
  saving.value = true
  error.value = ''
  try {
    await request(`/labels/${l.id}`, { method: 'DELETE' })
    labels.value = labels.value.filter(x => x.id !== l.id)
    changed.value = true
  } catch (e) {
    error.value = problem(e)
  } finally {
    saving.value = false
    confirmingId.value = null
  }
}

function close() {
  if (changed.value) emit('changed')
  emit('close')
}
function onKeydown(e, submit) {
  if (e.key === 'Enter') { e.preventDefault(); submit() }
}
</script>

<template>
  <AppModal :open="open" title="Labels" :persistent="saving" @close="close">
    <div v-if="loading" class="space-y-2" aria-busy="true">
      <div class="h-10 animate-pulse rounded-lg bg-surface-2"></div>
      <div class="h-10 animate-pulse rounded-lg bg-surface-2"></div>
    </div>
    <p v-else-if="loadError" class="text-sm text-danger">{{ loadError }}</p>

    <div v-else class="flex flex-col gap-4">
      <p class="-mt-2 text-sm text-muted">Labels group tasks across columns, such as "Design" or "Blocked". Everyone on the project except viewers can add or change them.</p>

      <ul v-if="labels.length" class="flex flex-col divide-y divide-border rounded-lg border border-border">
        <li v-for="l in labels" :key="l.id" class="px-3 py-2.5">
          <div v-if="editing.id === l.id" class="flex flex-col gap-2">
            <label :for="`label-name-${l.id}`" class="sr-only">Name</label>
            <input :id="`label-name-${l.id}`" v-model="editing.name" type="text" maxlength="30" class="field-input !py-2 text-sm" @keydown="onKeydown($event, save)" />
            <LabelColorPicker v-model="editing.color" :name="`label-color-${l.id}`" />
            <div class="flex gap-2">
              <button type="button" class="btn-primary !px-3 !py-1.5 text-sm" :disabled="saving || !editing.name.trim()" @click="save">{{ saving ? 'Saving…' : 'Save' }}</button>
              <button type="button" class="btn-secondary !px-3 !py-1.5 text-sm" :disabled="saving" @click="editing.id = null">Cancel</button>
            </div>
          </div>
          <div v-else class="flex items-center justify-between gap-3">
            <span :class="['inline-flex min-h-7 items-center rounded-full px-3 text-xs font-semibold', labelColor(l.color).chip]">{{ l.name }}</span>
            <span v-if="confirmingId === l.id" class="flex items-center gap-2 text-sm">
              <span class="hidden sm:inline text-fg">Remove from all tasks?</span>
              <button type="button" class="rounded-md bg-danger px-2.5 py-1 font-semibold text-bg hover:bg-danger/90 disabled:opacity-60" :disabled="saving" @click="remove(l)">Delete</button>
              <button type="button" class="px-1 text-muted hover:text-fg" @click="confirmingId = null">Keep</button>
            </span>
            <span v-else class="flex items-center gap-1">
              <button type="button" class="flex size-10 items-center justify-center rounded-md text-muted hover:bg-surface-2 hover:text-fg" :aria-label="`Edit ${l.name}`" title="Edit" @click="startEdit(l)">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">edit</span>
              </button>
              <button v-if="canDelete" type="button" class="flex size-10 items-center justify-center rounded-md text-muted hover:bg-danger/10 hover:text-danger" :aria-label="`Delete ${l.name}`" title="Delete" @click="confirmingId = l.id; editing.id = null">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">delete</span>
              </button>
            </span>
          </div>
        </li>
      </ul>
      <p v-else class="text-sm text-muted">No labels yet.</p>

      <div class="flex flex-col gap-2">
        <label for="label-new-name" class="field-label">Add a label</label>
        <div class="flex gap-2">
          <input id="label-new-name" v-model="adding.name" type="text" maxlength="30" class="field-input !py-2 text-sm flex-1" placeholder="Label name" @keydown="onKeydown($event, add)" />
          <button type="button" class="btn-primary !px-4 !py-2 text-sm" :disabled="saving || !adding.name.trim()" @click="add">Add</button>
        </div>
        <LabelColorPicker v-model="adding.color" name="label-new-color" />
      </div>
      <p v-if="error" role="alert" class="text-sm text-danger">{{ error }}</p>

      <div class="flex justify-end pt-1">
        <button type="button" class="btn-secondary" :disabled="saving" @click="close">Done</button>
      </div>
    </div>
  </AppModal>
</template>
