<!--
  Pick a task's labels from its project's, or add a new one on the spot.
  v-model is the chosen label ids; `labels` the project's labels. Emits
  `created` with a new label so the parent can add it to its list.
-->
<script setup>
const model = defineModel({ type: Array, default: () => [] })
const props = defineProps({
  projectId: { type: Number, default: null },
  labels:    { type: Array, default: () => [] },
  disabled:  { type: Boolean, default: false },
})
const emit = defineEmits(['created'])

const { request } = useApi()
const adding = ref(false)
const name = ref('')
const color = ref('blue')
const error = ref('')
const saving = ref(false)

const atMax = computed(() => model.value.length >= LABEL_MAX_PER_TASK)

function toggle(id) {
  if (model.value.includes(id)) model.value = model.value.filter(x => x !== id)
  else if (!atMax.value) model.value = [...model.value, id]
}

function startAdding() {
  adding.value = true
  error.value = ''
  name.value = ''
  // A color not used yet, so new labels look different
  color.value = LABEL_COLORS.find(c => c.value !== 'gray' && !props.labels.some(l => l.color === c.value))?.value ?? 'blue'
  nextTick(() => document.getElementById('new-label-name')?.focus())
}

async function add() {
  if (!name.value.trim() || saving.value) return
  saving.value = true
  error.value = ''
  try {
    const label = await request(`/projects/${props.projectId}/labels`, { method: 'POST', body: { name: name.value, color: color.value } })
    emit('created', label)
    if (!atMax.value) model.value = [...model.value, label.id]
    adding.value = false
  } catch (e) {
    error.value = validationErrors(e).name || validationErrors(e).color || "Couldn't add the label. Please try again."
  } finally {
    saving.value = false
  }
}

function onNameKeydown(e) {
  if (e.key === 'Enter') { e.preventDefault(); add() }
  if (e.key === 'Escape') { e.stopPropagation(); adding.value = false }
}
</script>

<template>
  <div role="group" aria-labelledby="task-labels-label" class="flex flex-col gap-1.5">
    <span id="task-labels-label" class="field-label">Labels <span class="text-muted font-normal">(optional)</span></span>
    <div class="flex flex-wrap items-center gap-1.5">
      <button
        v-for="l in labels" :key="l.id" type="button"
        :aria-pressed="model.includes(l.id)"
        :disabled="disabled || (!model.includes(l.id) && atMax)"
        :class="[
          'inline-flex min-h-8 items-center gap-1 rounded-full px-3 text-xs font-semibold transition disabled:opacity-50',
          labelColor(l.color).chip,
          model.includes(l.id) ? 'ring-2 ring-current' : 'opacity-60 hover:opacity-100',
        ]"
        @click="toggle(l.id)"
      >
        <span v-if="model.includes(l.id)" class="material-symbols-outlined text-[14px]" aria-hidden="true">check</span>
        {{ l.name }}
      </button>
      <button
        v-if="!adding && projectId" type="button"
        class="inline-flex min-h-8 items-center gap-1 rounded-full border border-dashed border-border px-3 text-xs font-medium text-muted hover:border-accent/50 hover:text-fg disabled:opacity-50"
        :disabled="disabled"
        @click="startAdding"
      >
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add</span>
        New label
      </button>
    </div>
    <p v-if="atMax" class="text-xs text-muted">A task can have up to {{ LABEL_MAX_PER_TASK }} labels.</p>

    <div v-if="adding" class="mt-1 flex flex-col gap-2 rounded-lg border border-border p-3">
      <div class="flex flex-col gap-1.5">
        <label for="new-label-name" class="text-xs font-medium text-fg">New label</label>
        <input id="new-label-name" v-model="name" type="text" maxlength="30" class="field-input !py-2 text-sm" placeholder="For example: Design, Blocked, Backend" @keydown="onNameKeydown" />
      </div>
      <LabelColorPicker v-model="color" name="new-label-color" />
      <p v-if="error" class="text-xs text-danger">{{ error }}</p>
      <div class="flex gap-2">
        <button type="button" class="btn-primary !px-3 !py-1.5 text-sm" :disabled="saving || !name.trim()" @click="add">{{ saving ? 'Adding…' : 'Add label' }}</button>
        <button type="button" class="btn-secondary !px-3 !py-1.5 text-sm" :disabled="saving" @click="adding = false">Cancel</button>
      </div>
    </div>
  </div>
</template>
