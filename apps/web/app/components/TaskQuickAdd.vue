<!--
  Add a task right in a project's lane: a title and when it's due. Shown on
  Home and the project's page while it has little in it. Emits `added` with
  the new task; the cursor stays here, ready for the next one.
-->
<script setup>
const props = defineProps({
  project:    { type: Object, required: true }, // { id, name, open }
  today:      { type: String, required: true },
  assigneeId: { type: Number, default: null },
})
const emit = defineEmits(['added'])
const { request } = useApi()

const WHEN = [
  { value: 0,    label: 'Today' },
  { value: 1,    label: 'Tomorrow' },
  { value: 7,    label: 'In a week' },
  { value: null, label: 'No date' },
]
const title = ref('')
const when = ref(0)
const saving = ref(false)
const error = ref('')
const input = ref(null)
const id = useId()

async function add() {
  if (!title.value.trim() || saving.value) return
  saving.value = true
  error.value = ''
  try {
    const task = await request(`/projects/${props.project.id}/tasks`, {
      method: 'POST',
      body: {
        title: title.value.trim(),
        due_date: when.value === null ? null : shiftDay(props.today, when.value),
        // Left out, the API decides: yours if you're alone on the project
        ...(props.assigneeId && { assignee_id: props.assigneeId }),
      },
    })
    title.value = ''
    emit('added', task)
    input.value?.focus()
  } catch (e) {
    error.value = validationErrors(e).title ?? "Couldn't add the task. Please try again."
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <form class="flex w-full max-w-xl flex-col gap-3 rounded-2xl bg-bg p-4 text-fg" @submit.prevent="add">
    <label :for="id" class="text-lg font-bold leading-tight">{{ project.open ? 'What comes next?' : 'What needs doing first?' }}</label>
    <div class="flex gap-2">
      <input :id="id" ref="input" v-model="title" type="text" maxlength="255" autocomplete="off" placeholder="e.g. Agree on the opening date" class="field-input min-w-0 flex-1" :aria-describedby="error ? `${id}-error` : undefined" />
      <button type="submit" class="btn-primary shrink-0" :disabled="saving || !title.trim()">{{ saving ? 'Adding…' : 'Add' }}</button>
    </div>
    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Due">
      <button
        v-for="w in WHEN" :key="w.label" type="button" :aria-pressed="when === w.value"
        :class="['min-h-10 rounded-full px-3.5 text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg', when === w.value ? 'bg-lane' : 'hover:bg-surface-2']"
        @click="when = w.value"
      >{{ w.label }}</button>
    </div>
    <p v-if="error" :id="`${id}-error`" role="alert" class="text-sm text-danger">{{ error }}</p>
  </form>
</template>
