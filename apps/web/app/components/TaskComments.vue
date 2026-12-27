<!--
  The comment thread under a task, oldest first, with a box to add one.
  People edit their own comments; the author and the project owner can
  delete them. Emits `changed` after any change, so the page behind can
  refresh its counts.
-->
<script setup>
const props = defineProps({
  taskId:   { type: Number, required: true },
  readonly: { type: Boolean, default: false }, // reading only
})
const emit = defineEmits(['changed'])

const { request } = useApi()
const { user } = useAuth()

const MAX = 5000
const comments = ref([])
const loading = ref(true)
const loadError = ref(false)
const draft = ref('')
const sending = ref(false)
const sendError = ref('')
const editingId = ref(null)
const editText = ref('')
const editError = ref('')
const savingEdit = ref(false)
const confirmingId = ref(null)
const deletingId = ref(null)
const list = ref(null)
const isMac = ref(false)

async function load() {
  loading.value = true
  loadError.value = false
  try {
    comments.value = await request(`/tasks/${props.taskId}/comments`)
  } catch {
    loadError.value = true
  } finally {
    loading.value = false
  }
}
onMounted(() => {
  isMac.value = /Mac|iPhone|iPad/.test(navigator.platform)
  load()
})

const message = e => validationErrors(e).body
  || (e?.statusCode === 403 ? "You can't do that on this task." : 'Something went wrong. Please try again.')

async function send() {
  const body = draft.value.trim()
  if (!body || sending.value) return
  sending.value = true
  sendError.value = ''
  try {
    comments.value.push(await request(`/tasks/${props.taskId}/comments`, { method: 'POST', body: { body } }))
    draft.value = ''
    emit('changed')
    await nextTick()
    list.value?.lastElementChild?.scrollIntoView({ block: 'nearest' })
  } catch (e) {
    sendError.value = message(e)
  } finally {
    sending.value = false
  }
}

function startEdit(c) {
  editingId.value = c.id
  editText.value = c.body
  editError.value = ''
  confirmingId.value = null
  nextTick(() => document.getElementById(`comment-edit-${c.id}`)?.focus())
}

async function saveEdit(c) {
  const body = editText.value.trim()
  if (!body || savingEdit.value) return
  savingEdit.value = true
  editError.value = ''
  try {
    Object.assign(c, await request(`/comments/${c.id}`, { method: 'PATCH', body: { body } }))
    editingId.value = null
  } catch (e) {
    editError.value = message(e)
  } finally {
    savingEdit.value = false
  }
}

async function remove(c) {
  deletingId.value = c.id
  try {
    await request(`/comments/${c.id}`, { method: 'DELETE' })
    comments.value = comments.value.filter(x => x.id !== c.id)
    emit('changed')
  } catch (e) {
    sendError.value = e?.statusCode === 403 ? "You can't delete that comment." : "Couldn't delete the comment. Please try again."
  } finally {
    deletingId.value = null
    confirmingId.value = null
  }
}

// Ctrl/⌘ + Enter sends. Escape with text typed stays in the box, so a draft
// isn't lost by closing the dialog.
function onDraftKeydown(e) {
  if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); send() }
  if (e.key === 'Escape' && draft.value.trim()) { e.stopPropagation(); e.target.blur() }
}
function onEditKeydown(e, c) {
  if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); saveEdit(c) }
  if (e.key === 'Escape') { e.stopPropagation(); editingId.value = null }
}
</script>

<template>
  <section aria-labelledby="task-comments-heading" class="flex flex-col gap-3">
    <h3 id="task-comments-heading" class="text-sm font-semibold text-fg">
      Comments<span v-if="comments.length" class="ml-1.5 font-normal text-muted">{{ comments.length }}</span>
    </h3>

    <div v-if="loading" class="space-y-3" aria-busy="true">
      <div class="h-12 animate-pulse rounded-lg bg-surface-2"></div>
    </div>
    <p v-else-if="loadError" class="text-sm text-muted">
      Couldn't load the comments. <button type="button" class="font-medium text-accent-fg hover:underline" @click="load">Try again</button>
    </p>

    <template v-else>
      <p v-if="!comments.length" class="text-sm text-muted">No comments yet.<template v-if="!readonly"> Questions, decisions and updates about this task go here.</template></p>
      <ol v-else ref="list" class="flex flex-col gap-4">
        <li v-for="c in comments" :key="c.id" class="flex gap-3">
          <span
            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-surface-2 text-xs font-semibold text-fg"
            aria-hidden="true"
          >{{ c.user ? initials(c.user.name) : '?' }}</span>
          <div class="min-w-0 flex-1">
            <p class="flex flex-wrap items-baseline gap-x-2 text-sm">
              <span class="font-semibold text-fg">{{ c.user?.name ?? 'Deleted user' }}<span v-if="c.user && c.user.id === user?.id" class="font-normal text-muted"> (you)</span></span>
              <time class="text-xs text-muted" :datetime="c.created_at" :title="fullTime(c.created_at)">{{ timeAgo(c.created_at) }}</time>
              <span v-if="c.edited_at" class="text-xs text-muted" :title="`Edited ${fullTime(c.edited_at)}`">· edited</span>
            </p>

            <div v-if="editingId === c.id" class="mt-1.5 flex flex-col gap-2">
              <label :for="`comment-edit-${c.id}`" class="sr-only">Edit your comment</label>
              <textarea
                :id="`comment-edit-${c.id}`" v-model="editText" rows="3" :maxlength="MAX"
                class="field-input resize-y" @keydown="onEditKeydown($event, c)"
              ></textarea>
              <p v-if="editError" class="text-xs text-danger">{{ editError }}</p>
              <div class="flex gap-2">
                <button type="button" class="btn-primary !px-3 !py-1.5 text-sm" :disabled="savingEdit || !editText.trim()" @click="saveEdit(c)">{{ savingEdit ? 'Saving…' : 'Save' }}</button>
                <button type="button" class="btn-secondary !px-3 !py-1.5 text-sm" :disabled="savingEdit" @click="editingId = null">Cancel</button>
              </div>
            </div>
            <template v-else>
              <p class="mt-0.5 whitespace-pre-wrap break-words text-sm leading-relaxed text-fg">{{ c.body }}</p>
              <div v-if="c.can?.update || c.can?.delete" class="mt-1 flex items-center gap-3 text-xs">
                <template v-if="confirmingId === c.id">
                  <span class="text-fg">Delete this comment?</span>
                  <button type="button" class="rounded bg-danger px-2 py-0.5 font-semibold text-bg hover:bg-danger/90 disabled:opacity-60" :disabled="deletingId === c.id" @click="remove(c)">
                    {{ deletingId === c.id ? 'Deleting…' : 'Delete' }}
                  </button>
                  <button type="button" class="text-muted hover:text-fg" @click="confirmingId = null">Keep</button>
                </template>
                <template v-else>
                  <button v-if="c.can.update" type="button" class="py-1 text-muted hover:text-fg hover:underline" @click="startEdit(c)">Edit</button>
                  <button v-if="c.can.delete" type="button" class="py-1 text-muted hover:text-danger hover:underline" @click="confirmingId = c.id">Delete</button>
                </template>
              </div>
            </template>
          </div>
        </li>
      </ol>

      <form v-if="!readonly" class="flex flex-col gap-2" novalidate @submit.prevent="send">
        <label for="task-comment-new" class="sr-only">Write a comment</label>
        <textarea
          id="task-comment-new" v-model="draft" rows="2" :maxlength="MAX"
          class="field-input resize-y" placeholder="Write a comment…"
          @keydown="onDraftKeydown"
        ></textarea>
        <p v-if="sendError" role="alert" class="text-xs text-danger">{{ sendError }}</p>
        <div class="flex items-center justify-between gap-3">
          <span class="text-xs text-muted">
            <template v-if="draft.length > MAX - 500">{{ MAX - draft.length }} characters left</template>
            <template v-else><span class="hidden sm:inline">{{ isMac ? '⌘' : 'Ctrl' }} + Enter to send</span></template>
          </span>
          <button type="submit" class="btn-primary !px-4 !py-2 text-sm" :disabled="sending || !draft.trim()">
            {{ sending ? 'Sending…' : 'Comment' }}
          </button>
        </div>
      </form>
    </template>
  </section>
</template>
