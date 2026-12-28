<!--
  The open task, beside the list it came from. On wide screens (xl, or 1440px
  when the page needs the room) it's part of the page; below that it slides
  over the page, and fills a phone.
  Put it last in a flex row, after the page's content.
  Changes to who, stage, priority, due date and labels wait for "Save
  changes", and closing or leaving with some unsaved asks first. The checklist,
  files and comments save as you go; "Edit details" opens the full form for
  the rest. Viewers see the same without anything to change.
  Emits `close`, `changed` after something was saved, and `finish` and
  `delete` for the parent to do, so both can be undone in its list.
-->
<script setup>
const props = defineProps({
  task:  { type: Object, default: null },
  today: { type: String, required: true },
  wide:  { type: Boolean, default: false }, // the page needs room: a board or calendar
})
const emit = defineEmits(['close', 'changed', 'finish', 'delete'])

const { request } = useApi()
const { user } = useAuth()

const full = ref(null)     // with its description, checklist, files…
const members = ref([])
const labels = ref([])
const failed = ref('')
const error = ref('')
const saving = ref(0)
const editing = ref(false) // the full form is open over the page
const loadCount = ref(0)   // fresh checklist, files and comments for each load
const closeButton = ref(null)

const editable = computed(() => !full.value || canEditTask(full.value))

// Changes wait here until "Save changes": due_date, assignee_id, status,
// priority and label_ids. Only the ones that differ from what's saved count.
const draft = ref({})
const justSaved = ref(false)
const savedValues = computed(() => ({
  due_date: full.value?.due_on ?? null,
  assignee_id: full.value?.assignee?.id ?? null,
  status: full.value?.status,
  priority: full.value?.priority,
  label_ids: (full.value?.labels ?? []).map(l => l.id),
}))
const plain = v => Array.isArray(v) ? [...v].sort((a, b) => a - b).join() : v
const changes = computed(() => full.value && editable.value
  ? Object.fromEntries(Object.entries(draft.value).filter(([k, v]) => plain(v) !== plain(savedValues.value[k])))
  : {})
const dirty = computed(() => Object.keys(changes.value).length > 0)
const values = computed(() => ({ ...savedValues.value, ...draft.value }))
// As it will be once saved
const shown = computed(() => (full.value ? { ...props.task, ...full.value, due_on: values.value.due_date, status: values.value.status } : props.task))
const assignable = computed(() => members.value.filter(canTakeTasks))
const late = computed(() => shown.value && isTaskLate(shown.value, props.today))

async function load() {
  const id = props.task.id
  failed.value = ''
  try {
    const t = await request(`/tasks/${id}`)
    if (props.task?.id !== id) return // another one was opened meanwhile
    full.value = t
    loadCount.value++
    const [project, list] = await Promise.all([request(`/projects/${t.project.id}`), request(`/projects/${t.project.id}/labels`)])
    if (props.task?.id !== id) return
    members.value = project.members
    labels.value = list
  } catch (e) {
    if (props.task?.id === id) failed.value = [403, 404].includes(e?.statusCode) ? "This task doesn't exist any more, or you're not on its project." : "Couldn't load the rest of this task."
  }
}

watch(() => props.task?.id, async (id) => {
  full.value = null
  members.value = []
  labels.value = []
  error.value = ''
  editing.value = false
  draft.value = {}
  justSaved.value = false
  if (!id) return
  load()
  await nextTick()
  closeButton.value?.focus({ preventScroll: true })
}, { immediate: true })

// Changed from its row while open here (ticked off, moved, reassigned)
watch(() => props.task, (now, before) => {
  if (now && before && now.id === before.id && full.value && !saving.value) take(now)
})
watch(() => props.task && [props.task.status, props.task.priority, props.task.assignee?.id, props.task.due_on].join(), () => {
  if (props.task && full.value?.id === props.task.id && !saving.value) take(props.task)
})
const FIELDS = ['title', 'status', 'status_label', 'priority', 'priority_label', 'assignee', 'due_on', 'due_date', 'completed_at', 'type', 'labels']
function take(from) {
  const next = { ...full.value }
  for (const f of FIELDS) if (from[f] !== undefined) next[f] = from[f]
  full.value = next
}

function set(fields) {
  draft.value = { ...draft.value, ...fields }
  justSaved.value = false
}

let savedTimer
async function patch(fields) {
  const id = props.task.id
  error.value = ''
  saving.value++
  try {
    const saved = await request(`/tasks/${id}`, { method: 'PATCH', body: fields })
    if (full.value?.id === id) {
      take(saved)
      // Anything changed again meanwhile is still to be saved
      draft.value = Object.fromEntries(Object.entries(draft.value).filter(([k, v]) => !(k in fields) || plain(v) !== plain(fields[k])))
    }
    return true
  } catch (e) {
    if (full.value?.id === id) error.value = Object.values(validationErrors(e))[0] ?? (e?.statusCode === 403 ? "You can't change this task." : "Couldn't save your changes. Please try again.")
    return false
  } finally {
    saving.value--
  }
}
async function saveChanges() {
  if (!dirty.value || saving.value) return false
  if (!await patch(changes.value)) return false
  justSaved.value = true
  clearTimeout(savedTimer)
  savedTimer = setTimeout(() => { justSaved.value = false }, 3000)
  emit('changed')
  return true
}
async function discard() {
  draft.value = {}
  error.value = ''
  await nextTick()
  if (document.activeElement === document.body) saveButton.value?.focus()
}

// Finishing or reopening happens straight away; other changes are saved first
async function finish() {
  if (saving.value) return
  const { status, ...rest } = changes.value
  if (Object.keys(rest).length && !await patch(rest)) return
  draft.value = {}
  emit('finish')
}
async function reopen() {
  if (saving.value) return
  const { status, ...draftRest } = draft.value
  draft.value = draftRest
  if (await patch({ status: 'todo' })) emit('changed')
}

// Leaving with unsaved changes: save them, discard them, or stay
const saveButton = ref(null)
const asking = ref(false)
let answer = null
function askToLeave() {
  if (!dirty.value) return true
  answer?.(false)
  asking.value = true
  return new Promise((resolve) => { answer = resolve })
}
async function decide(choice) {
  if (choice === 'save') {
    const ok = await saveChanges()
    if (!ok && dirty.value) choice = 'stay' // the panel says why
  }
  asking.value = false
  if (choice === 'discard') draft.value = {}
  answer?.(choice !== 'stay')
  answer = null
  if (choice === 'stay') {
    await nextTick()
    saveButton.value?.focus()
  }
}
useLeaveGuard(askToLeave, () => dirty.value)
async function requestClose() {
  if (await askToLeave()) emit('close')
}
async function editDetails() {
  if (await askToLeave()) editing.value = true
}

const labelIds = computed({ get: () => values.value.label_ids, set: ids => set({ label_ids: ids }) })
// New, or renamed or recolored
function onLabelSaved(label) {
  labels.value = [...labels.value.filter(l => l.id !== label.id), label].sort((a, b) => a.name.localeCompare(b.name))
  emit('changed')
}

// A date counts once it's complete; typing one goes through half-typed years
function setDue(value) {
  if (value && value < '2000-01-01') return
  set({ due_date: value || null })
}

function putOff(days) {
  setDue(shiftDay(props.today, days))
  document.getElementById('panel-due')?.focus() // the button goes away
}

function onEdited() {
  editing.value = false
  load()
  emit('changed')
}

function onKeydown(e) {
  if (e.key !== 'Escape' || e.defaultPrevented || !props.task) return
  if (e.target.closest?.('input, textarea, select') || document.querySelector('[role="dialog"][aria-modal="true"], [role="menu"]')) return
  requestClose()
}
onMounted(() => document.addEventListener('keydown', onKeydown))
onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKeydown)
  clearTimeout(savedTimer)
})

const row = 'flex min-h-12 items-center gap-3'
const name = 'w-[72px] shrink-0 text-muted'
const field = 'field-input min-h-11 min-w-0 flex-1 !py-2'
</script>

<template>
  <template v-if="task">
    <div :class="['fixed inset-0 z-40 hidden bg-black/40 sm:block', wide ? 'min-[1440px]:hidden' : 'xl:hidden']" aria-hidden="true" @click="requestClose"></div>
    <aside
      :aria-label="`Task ${task.code}`"
      :class="['custom-scrollbar flex scroll-pb-24 flex-col fixed inset-y-0 right-0 z-40 w-full shrink-0 overflow-y-auto overscroll-contain bg-bg text-sm text-fg sm:w-[420px] sm:border-l sm:border-border', wide ? 'min-[1440px]:sticky min-[1440px]:inset-y-auto min-[1440px]:top-0 min-[1440px]:z-10 min-[1440px]:h-dvh min-[1440px]:w-[372px]' : 'xl:sticky xl:inset-y-auto xl:top-0 xl:z-10 xl:h-dvh xl:w-[372px]', shown.project && laneClass(shown.project.color)]"
    >
      <div v-if="!editing" class="shrink-0 grow px-4 pb-10 pt-4 sm:px-7 lg:pt-8">
        <div class="flex items-center justify-between">
          <span class="text-muted">{{ task.code }}</span>
          <button ref="closeButton" type="button" class="-mr-2 min-h-11 rounded-lg px-2 font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg" @click="requestClose">Close</button>
        </div>
        <h2 class="mb-4 mt-1 text-2xl font-semibold leading-tight [overflow-wrap:anywhere] [text-wrap:balance]">{{ shown.title }}</h2>

        <div v-if="failed" class="mb-3" role="alert">
          <p>{{ failed }}</p>
          <button type="button" class="link-button -ml-2" @click="load">Try again</button>
        </div>
        <div v-else-if="!full" class="space-y-3" aria-busy="true">
          <div v-for="n in 4" :key="n" class="h-10 animate-pulse rounded-[10px] bg-surface-2"></div>
        </div>

        <template v-else>
          <div :class="row">
            <component :is="editable ? 'label' : 'span'" :for="editable ? 'panel-due' : undefined" :class="name">Due</component>
            <span v-if="!editable">{{ full.due_on ? formatDate(full.due_on) : 'No date' }}</span>
            <input v-else id="panel-due" type="date" :value="values.due_date ?? ''" :class="field" @change="setDue($event.target.value)" />
            <span v-if="late" class="shrink-0 whitespace-nowrap font-semibold text-danger">{{ dueLabel(shown, today) }}</span>
          </div>
          <!-- Late: put it off without the date picker -->
          <div v-if="late && editable" class="-mt-1 mb-1 flex items-center gap-1 pl-[84px]">
            <span class="text-muted">Move to</span>
            <button type="button" class="link-button" @click="putOff(0)">today</button>
            <button type="button" class="link-button" @click="putOff(1)">tomorrow</button>
          </div>
          <div :class="row">
            <component :is="editable ? 'label' : 'span'" :for="editable ? 'panel-who' : undefined" :class="name">Who</component>
            <span v-if="!editable">{{ assigneeLabel(full, user?.id) }}</span>
            <select v-else id="panel-who" :class="field" @change="set({ assignee_id: Number($event.target.value) || null })">
              <option value="" :selected="!values.assignee_id">Nobody yet</option>
              <option v-if="full.assignee && !assignable.some(m => m.id === full.assignee.id)" :value="full.assignee.id" :selected="full.assignee.id === values.assignee_id">{{ full.assignee.id === user?.id ? 'You' : full.assignee.name }}</option>
              <option v-for="m in assignable" :key="m.id" :value="m.id" :selected="m.id === values.assignee_id">{{ m.id === user?.id ? 'You' : m.name }}</option>
            </select>
          </div>
          <div :class="row">
            <component :is="editable ? 'label' : 'span'" :for="editable ? 'panel-stage' : undefined" :class="name">Stage</component>
            <span v-if="!editable">{{ TASK_COLUMNS.find(s => s.value === full.status)?.label }}</span>
            <select v-else id="panel-stage" :class="field" @change="set({ status: $event.target.value })">
              <option v-for="s in TASK_COLUMNS" :key="s.value" :value="s.value" :selected="s.value === values.status">{{ s.label }}</option>
            </select>
          </div>
          <div :class="row">
            <component :is="editable ? 'label' : 'span'" :for="editable ? 'panel-priority' : undefined" :class="name">Priority</component>
            <span v-if="!editable" class="capitalize">{{ full.priority }}</span>
            <select v-else id="panel-priority" :class="field" @change="set({ priority: $event.target.value })">
              <option v-for="p in ['low', 'medium', 'high', 'urgent']" :key="p" :value="p" :selected="p === values.priority">{{ p[0].toUpperCase() + p.slice(1) }}</option>
            </select>
          </div>
          <div :class="row">
            <span :class="name">Project</span>
            <NuxtLink :to="`/projects/${full.project.id}`" class="flex min-w-0 items-center gap-2 hover:underline">
              <span class="size-[9px] shrink-0 rounded-full bg-lane-strong" aria-hidden="true"></span><span class="truncate">{{ full.project.name }}</span>
            </NuxtLink>
          </div>

          <p v-if="full.description" class="mt-4 whitespace-pre-line leading-relaxed [overflow-wrap:anywhere]">{{ full.description }}</p>

          <TaskChecklist v-if="editable || full.checklist?.length" :key="`c${loadCount}`" class="mt-5" :task-id="task.id" :items="full.checklist ?? []" :readonly="!editable" @changed="emit('changed')" />

          <template v-if="editable">
          <button v-if="full.status !== 'done'" type="button" class="btn-secondary mt-5 w-full" @click="finish">Mark done</button>
          <button v-else type="button" class="btn-secondary mt-5 w-full" @click="reopen">Reopen</button>
          </template>

          <div class="mt-7 space-y-6 border-t border-border pt-6">
            <div v-if="!editable && full.labels?.length">
              <h3 class="field-label mb-1.5">Labels</h3>
              <TaskLabelChips :labels="full.labels" :max="99" />
            </div>
            <TaskLabelPicker v-if="editable" v-model="labelIds" :project-id="full.project.id" :labels="labels" @saved="onLabelSaved" />
            <TaskAttachments v-if="editable || full.attachments?.length" :key="`f${loadCount}`" :task-id="task.id" :attachments="full.attachments ?? []" :readonly="!editable" :disabled="!editable" @changed="emit('changed')" />
            <TaskComments :key="`m${loadCount}`" :task-id="task.id" :readonly="!editable" @changed="emit('changed')" />
          </div>

          <p class="mt-7 border-t border-border pt-4 text-muted">
            <template v-if="full.reporter">Added by {{ full.reporter.id === user?.id ? 'you' : full.reporter.name }}</template><template v-if="full.created_at">{{ full.reporter ? ' on' : 'Added' }} {{ shortDate(full.created_at) }}</template><template v-if="!editable">. You can view this project, not change it.</template>
          </p>
          <div class="-ml-2 flex gap-3">
            <button v-if="editable" type="button" class="link-button" @click="editDetails">Edit details</button>
            <button v-if="full.can?.delete" type="button" class="link-button !text-danger" @click="emit('delete')">Delete</button>
          </div>
        </template>
      </div>
      <!-- Always in reach. Not disabled when there's nothing to save, so it keeps keyboard focus -->
      <div v-if="full && editable && !editing" class="sticky bottom-0 z-[2] shrink-0 border-t border-border bg-bg px-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] pt-3 sm:px-7">
        <p v-if="error" role="alert" class="mb-3 rounded-[10px] bg-danger/10 px-3 py-2 text-danger">{{ error }}</p>
        <div class="flex gap-2">
          <button ref="saveButton" type="button" :aria-disabled="!dirty || !!saving" :class="['btn-primary flex-1', (!dirty || saving) && 'cursor-not-allowed opacity-60']" @click="saveChanges">
            {{ saving ? 'Saving…' : justSaved && !dirty ? 'Saved' : 'Save changes' }}
          </button>
          <button v-if="dirty && !saving" type="button" class="btn-secondary" @click="discard">Discard</button>
        </div>
        <span class="sr-only" role="status">{{ dirty ? 'Unsaved changes' : justSaved ? 'Changes saved' : '' }}</span>
      </div>

      <AppModal :open="asking" title="Save your changes?" :persistent="!!saving" @close="decide('stay')">
        <p class="text-fg">You changed “{{ shown.title }}” but haven't saved it.</p>
        <div class="mt-5 flex flex-wrap gap-2">
          <button type="button" class="btn-primary" :disabled="!!saving" @click="decide('save')">{{ saving ? 'Saving…' : 'Save changes' }}</button>
          <button type="button" class="btn-secondary" :disabled="!!saving" @click="decide('discard')">Discard them</button>
          <button type="button" class="link-button" :disabled="!!saving" @click="decide('stay')">Keep editing</button>
        </div>
      </AppModal>
      <TaskFormModal :open="editing" :task="task" @close="editing = false" @saved="onEdited" @deleted="editing = false; emit('changed'); emit('close')" />
    </aside>
  </template>
</template>
