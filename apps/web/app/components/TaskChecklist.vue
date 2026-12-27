<!--
  A task's checklist: steps to tick off, rename (click the text), reorder
  (drag a row, or arrow keys on its handle) and remove.
  - With `taskId`, every change is saved straight away.
  - Without one (a task not created yet), steps are kept here until the
    parent calls `saveQueued(taskId)` after creating the task.
  Emits `changed` after a saved change, and `busy` while saving queued steps.
-->
<script setup>
const props = defineProps({
  taskId:   { type: Number, default: null },
  items:    { type: Array, default: () => [] },
  disabled: { type: Boolean, default: false },
  readonly: { type: Boolean, default: false }, // just the steps
})
const emit = defineEmits(['changed', 'busy'])

const { request } = useApi()
const MAX_STEPS = 50
const MAX_LENGTH = 300

let nextKey = 0
const steps = ref(props.items.map(i => ({ ...i, key: `s${i.id}` })))
const draft = ref('')
const error = ref('')
const editingKey = ref(null)
const editText = ref('')
const announce = ref('') // read out after a keyboard move

const done = computed(() => steps.value.filter(s => s.done).length)
const hasQueued = computed(() => steps.value.some(s => !s.id))
const pending = ref(0) // saves in flight: reordering waits for them
const fail = (e, fallback) => { error.value = validationErrors(e).body || (e?.statusCode === 403 ? "You can't change this task." : fallback) }

async function add() {
  const body = draft.value.trim()
  if (!body) return
  if (steps.value.length >= MAX_STEPS) { error.value = `A checklist can have up to ${MAX_STEPS} steps.`; return }
  error.value = ''
  const step = reactive({ key: `n${nextKey++}`, body, done: false })
  steps.value.push(step)
  draft.value = ''
  if (!props.taskId) return
  pending.value++
  try {
    Object.assign(step, await request(`/tasks/${props.taskId}/checklist`, { method: 'POST', body: { body } }))
    emit('changed')
  } catch (e) {
    steps.value = steps.value.filter(s => s !== step)
    draft.value = body
    fail(e, "Couldn't add the step. Please try again.")
  } finally {
    pending.value--
  }
}

async function toggle(step) {
  step.done = !step.done
  if (!props.taskId || !step.id) return
  error.value = ''
  try {
    await request(`/checklist-items/${step.id}`, { method: 'PATCH', body: { done: step.done } })
    emit('changed')
  } catch (e) {
    step.done = !step.done
    fail(e, "Couldn't save that. Please try again.")
  }
}

function startEdit(step) {
  if (props.disabled) return
  editingKey.value = step.key
  editText.value = step.body
  nextTick(() => document.getElementById(`step-edit-${step.key}`)?.select())
}
async function saveEdit(step) {
  if (editingKey.value !== step.key) return
  editingKey.value = null
  const body = editText.value.trim()
  if (!body || body === step.body) return
  const before = step.body
  step.body = body
  if (!props.taskId || !step.id) return
  error.value = ''
  try {
    await request(`/checklist-items/${step.id}`, { method: 'PATCH', body: { body } })
    emit('changed')
  } catch (e) {
    step.body = before
    fail(e, "Couldn't rename the step. Please try again.")
  }
}

async function remove(step) {
  const index = steps.value.indexOf(step)
  steps.value = steps.value.filter(s => s !== step)
  if (!props.taskId || !step.id) return
  error.value = ''
  try {
    await request(`/checklist-items/${step.id}`, { method: 'DELETE' })
    emit('changed')
  } catch (e) {
    steps.value.splice(index, 0, step)
    fail(e, "Couldn't remove the step. Please try again.")
  }
}

// Reordering
async function moveTo(step, to) {
  const from = steps.value.indexOf(step)
  if (to < 0 || to >= steps.value.length || to === from) return
  const before = [...steps.value]
  const list = [...steps.value]
  list.splice(from, 1)
  list.splice(to, 0, step)
  steps.value = list
  if (!props.taskId || pending.value) return
  error.value = ''
  try {
    await request(`/tasks/${props.taskId}/checklist/order`, { method: 'PUT', body: { ids: list.map(s => s.id) } })
    emit('changed')
  } catch (e) {
    steps.value = before
    error.value = validationErrors(e).ids || "Couldn't save the new order. Please try again."
  }
}
async function onHandleKeydown(e, step) {
  const delta = e.key === 'ArrowUp' ? -1 : e.key === 'ArrowDown' ? 1 : 0
  if (!delta) return
  e.preventDefault()
  const to = steps.value.indexOf(step) + delta
  if (to < 0 || to >= steps.value.length) return
  announce.value = `Moved to position ${to + 1} of ${steps.value.length}`
  await moveTo(step, to)
  await nextTick()
  document.getElementById(`step-handle-${step.key}`)?.focus()
}

const dragKey = ref(null)
const overIndex = ref(null)
function onDragStart(e, step) {
  if (props.disabled || editingKey.value) return e.preventDefault()
  dragKey.value = step.key
  e.dataTransfer.effectAllowed = 'move'
  e.dataTransfer.setData('text/plain', step.body)
}
function onDragOver(e, index) {
  if (!dragKey.value) return
  e.preventDefault()
  const r = e.currentTarget.getBoundingClientRect()
  overIndex.value = e.clientY < r.top + r.height / 2 ? index : index + 1
}
function onDrop() {
  const step = steps.value.find(s => s.key === dragKey.value)
  const from = steps.value.indexOf(step)
  let to = overIndex.value
  dragKey.value = null
  overIndex.value = null
  if (!step || to === null) return
  if (to > from) to-- // the step itself leaves its old place
  moveTo(step, to)
}
function onDragEnd() {
  dragKey.value = null
  overIndex.value = null
}

/** After creating the task: save the steps, in order. Resolves to how many failed. */
async function saveQueued(taskId) {
  emit('busy', true)
  let failed = 0
  for (const step of steps.value.filter(s => !s.id)) {
    try {
      const ticked = step.done // the new step comes back not done
      Object.assign(step, await request(`/tasks/${taskId}/checklist`, { method: 'POST', body: { body: step.body } }))
      if (ticked) {
        step.done = true
        await request(`/checklist-items/${step.id}`, { method: 'PATCH', body: { done: true } })
      }
    } catch {
      failed++
    }
  }
  emit('busy', false)
  if (failed) error.value = `${failed === 1 ? 'A step' : `${failed} steps`} couldn't be saved.`
  return failed
}

function onDraftKeydown(e) {
  // Enter adds the step rather than submitting the task form
  if (e.key === 'Enter') { e.preventDefault(); add() }
}
function onEditKeydown(e, step) {
  if (e.key === 'Enter') { e.preventDefault(); saveEdit(step) }
  if (e.key === 'Escape') { e.stopPropagation(); editingKey.value = null }
}

defineExpose({ saveQueued, hasQueued })
</script>

<template>
  <div role="group" aria-labelledby="task-checklist-label" class="flex flex-col gap-1.5">
    <div class="flex items-baseline justify-between gap-2">
      <span id="task-checklist-label" class="field-label">Checklist<span v-if="!readonly" class="text-muted font-normal"> (optional)</span></span>
      <span v-if="steps.length" :class="['text-xs tabular-nums', done === steps.length ? 'font-semibold text-success' : 'text-muted']">
        {{ done }}/{{ steps.length }}<span class="sr-only"> done</span>
      </span>
    </div>
    <div v-if="steps.length" class="h-1 overflow-hidden rounded-full bg-surface-2" aria-hidden="true">
      <div class="h-full rounded-full bg-success transition-[width] duration-200 ease-out" :style="{ width: `${(done / steps.length) * 100}%` }"></div>
    </div>

    <ul v-if="readonly" class="flex flex-col">
      <li v-for="step in steps" :key="step.key" class="flex items-start gap-2.5 py-1.5">
        <span class="material-symbols-outlined text-[18px]" :class="step.done ? 'text-success' : 'text-muted'" aria-hidden="true">{{ step.done ? 'check_circle' : 'radio_button_unchecked' }}</span>
        <span :class="['min-w-0 flex-1 text-sm [overflow-wrap:anywhere]', step.done ? 'text-muted line-through' : 'text-fg']">{{ step.body }}<span v-if="step.done" class="sr-only"> (done)</span></span>
      </li>
    </ul>
    <ul v-else-if="steps.length" class="flex flex-col" @dragover.prevent @drop.prevent="onDrop">
      <li
        v-for="(step, i) in steps" :key="step.key"
        :draggable="!disabled && editingKey !== step.key"
        :class="[
          'group relative flex items-center gap-1 rounded-md py-0.5 pr-1 hover:bg-surface-2/60',
          dragKey === step.key && 'opacity-40',
        ]"
        @dragstart="onDragStart($event, step)"
        @dragover="onDragOver($event, i)"
        @dragend="onDragEnd"
      >
        <div v-if="overIndex === i" class="absolute -top-px inset-x-0 h-0.5 rounded-full bg-accent" aria-hidden="true"></div>
        <div v-if="overIndex === i + 1 && i === steps.length - 1" class="absolute -bottom-px inset-x-0 h-0.5 rounded-full bg-accent" aria-hidden="true"></div>
        <button
          :id="`step-handle-${step.key}`" type="button"
          class="flex h-9 w-6 shrink-0 cursor-grab items-center justify-center rounded text-muted/60 hover:text-fg focus-visible:text-fg disabled:cursor-default"
          :aria-label="`Move ${step.body}. Use the up and down arrow keys.`"
          :disabled="disabled"
          @keydown="onHandleKeydown($event, step)"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">drag_indicator</span>
        </button>
        <input
          :id="`step-${step.key}`" type="checkbox" :checked="step.done" :disabled="disabled"
          class="size-[18px] shrink-0 cursor-pointer rounded border-border bg-surface-2 text-success focus:ring-success/40 focus:ring-offset-surface"
          :aria-label="step.body"
          @change="toggle(step)"
        />
        <input
          v-if="editingKey === step.key"
          :id="`step-edit-${step.key}`" v-model="editText" type="text" :maxlength="MAX_LENGTH"
          class="field-input ml-1 flex-1 !py-1.5 text-sm" aria-label="Rename the step"
          @keydown="onEditKeydown($event, step)" @blur="saveEdit(step)"
        />
        <button
          v-else type="button"
          :class="['ml-1 min-h-9 flex-1 break-words py-1 text-left text-sm', step.done ? 'text-muted line-through' : 'text-fg']"
          :disabled="disabled"
          @click="startEdit(step)"
        ><span class="sr-only">Rename: </span>{{ step.body }}</button>
        <button
          type="button"
          class="flex size-9 shrink-0 items-center justify-center rounded-md text-muted opacity-0 hover:bg-danger/10 hover:text-danger focus-visible:opacity-100 group-hover:opacity-100 [@media(hover:none)]:opacity-100 disabled:hidden"
          :disabled="disabled" :aria-label="`Remove ${step.body}`" title="Remove"
          @click="remove(step)"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
        </button>
      </li>
    </ul>

    <div v-if="!readonly && steps.length < MAX_STEPS" class="flex gap-2">
      <label for="task-checklist-new" class="sr-only">Add a step</label>
      <input
        id="task-checklist-new" v-model="draft" type="text" :maxlength="MAX_LENGTH" :disabled="disabled"
        class="field-input flex-1 !py-2 text-sm" placeholder="Add a step"
        @keydown="onDraftKeydown"
      />
      <button type="button" class="btn-secondary !px-3 !py-2 text-sm" :disabled="disabled || !draft.trim()" @click="add">Add</button>
    </div>
    <p v-if="error" role="alert" class="text-xs text-danger">{{ error }}</p>
    <p class="sr-only" aria-live="polite">{{ announce }}</p>
  </div>
</template>
