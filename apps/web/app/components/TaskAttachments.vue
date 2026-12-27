<!--
  A task's files: the ones it has, and adding more by choosing, dropping or
  pasting them.
  - With `taskId`, new files upload straight away.
  - Without one (a task not created yet), they wait until the parent calls
    `uploadQueued(taskId)` after creating the task.
  Emits `changed` when a file was added or removed, and `busy` while
  uploading.
-->
<script setup>
const props = defineProps({
  taskId:      { type: Number, default: null },
  attachments: { type: Array, default: () => [] },
  disabled:    { type: Boolean, default: false },
  readonly:    { type: Boolean, default: false }, // just the files
})
const emit = defineEmits(['changed', 'busy'])

const { request } = useApi()

let nextKey = 0
const fromApi = a => ({ ...a, key: `a${a.id}`, status: 'done' })
const items = ref(props.attachments.map(fromApi))
const input = ref(null)
const dragging = ref(false)
const confirmingKey = ref(null)
const removingKey = ref(null)
const notice = ref('')

const kept = computed(() => items.value.filter(i => i.status !== 'rejected'))
const uploading = computed(() => items.value.some(i => i.status === 'uploading'))
const hasQueued = computed(() => items.value.some(i => i.status === 'queued'))
watch(uploading, busy => emit('busy', busy))

async function add(fileList) {
  notice.value = ''
  for (const original of Array.from(fileList ?? [])) {
    if (kept.value.length >= ATTACHMENTS_PER_TASK) {
      notice.value = `A task can have up to ${ATTACHMENTS_PER_TASK} files.`
      break
    }
    const key = `n${nextKey++}`
    // Show it straight away, then shrink it if it's a big photo
    items.value.push({ key, name: original.name, size: original.size, status: 'preparing', progress: 0 })
    const file = await prepareFile(original)
    const item = items.value.find(i => i.key === key)
    if (!item) continue // removed meanwhile
    const problem = attachmentProblem(file)
    const isImage = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'].includes(file.type)
    Object.assign(item, {
      file, name: file.name, size: file.size, is_image: isImage,
      preview: isImage && !problem ? URL.createObjectURL(file) : null,
      status: problem ? 'rejected' : 'queued',
      error: problem,
    })
  }
  if (props.taskId) uploadQueued(props.taskId)
}

let running = null
/** Upload every waiting file, one at a time. Resolves to how many didn't make it. */
function uploadQueued(taskId) {
  running ??= (async () => {
    let item
    while ((item = items.value.find(i => i.status === 'queued'))) await upload(item, taskId)
    running = null
  })()
  return running.then(() => items.value.filter(i => i.tried && i.status !== 'done').length)
}

async function upload(item, taskId) {
  item.status = 'uploading'
  item.progress = 0
  item.error = null
  item.tried = true
  const handle = uploadAttachment(taskId, item.file, f => { item.progress = f })
  item.abort = handle.abort
  try {
    const saved = await handle.done
    if (item.preview) URL.revokeObjectURL(item.preview)
    Object.assign(item, fromApi(saved), { key: item.key, file: null, preview: null, abort: null })
    emit('changed')
  } catch (e) {
    // failed: can be retried; rejected: the server refused it
    Object.assign(item, { status: e.retryable ? 'failed' : 'rejected', error: e.message, abort: null })
  }
}

function retry(item) {
  item.status = 'queued'
  item.error = null
  if (props.taskId) uploadQueued(props.taskId)
}

function drop(item) {
  if (item.status === 'uploading') item.abort?.()
  if (item.preview) URL.revokeObjectURL(item.preview)
  items.value = items.value.filter(i => i.key !== item.key)
}

async function remove(item) {
  removingKey.value = item.key
  notice.value = ''
  try {
    await request(`/attachments/${item.id}`, { method: 'DELETE' })
    drop(item)
    emit('changed')
  } catch (e) {
    notice.value = e?.statusCode === 403 ? `You can't remove ${item.name}.` : `Couldn't remove ${item.name}. Please try again.`
  } finally {
    removingKey.value = null
    confirmingKey.value = null
  }
}

function onPick(e) {
  add(e.target.files)
  e.target.value = '' // so choosing the same file again still counts
}
function onDrop(e) {
  dragging.value = false
  if (!props.disabled) add(e.dataTransfer?.files)
}
// Screenshots pasted anywhere in the dialog. Pasted text is left alone.
function onPaste(e) {
  const files = e.clipboardData?.files
  if (props.disabled || !files?.length) return
  e.preventDefault()
  add(files)
}
onMounted(() => document.addEventListener('paste', onPaste))
onBeforeUnmount(() => {
  document.removeEventListener('paste', onPaste)
  for (const i of items.value) {
    i.abort?.()
    if (i.preview) URL.revokeObjectURL(i.preview)
  }
})

const meta = (i) => [formatBytes(i.size), i.user?.name].filter(Boolean).join(' · ')

defineExpose({ uploadQueued, hasQueued, uploading })
</script>

<template>
  <div role="group" aria-labelledby="task-files-label" class="flex flex-col gap-1.5">
    <span id="task-files-label" class="field-label">Files<span v-if="!readonly" class="text-muted font-normal"> (optional)</span></span>

    <ul v-if="items.length" class="flex flex-col divide-y divide-border rounded-lg border border-border">
      <li v-for="item in items" :key="item.key" class="flex items-center gap-3 px-3 py-2">
        <!-- Thumbnail or file icon -->
        <a
          v-if="item.status === 'done'"
          :href="item.is_image ? item.url : item.download_url"
          :target="item.is_image ? '_blank' : undefined"
          rel="noopener"
          tabindex="-1"
          aria-hidden="true"
          class="shrink-0"
        >
          <img v-if="item.is_image" :src="item.url" alt="" loading="lazy" class="size-10 rounded-md border border-border object-cover bg-surface-2" />
          <span v-else class="flex size-10 items-center justify-center rounded-md bg-surface-2 text-muted">
            <span class="material-symbols-outlined text-[22px]">{{ fileIcon(item.name) }}</span>
          </span>
        </a>
        <span v-else class="shrink-0" aria-hidden="true">
          <img v-if="item.preview && item.status !== 'rejected'" :src="item.preview" alt="" class="size-10 rounded-md border border-border object-cover" @error="item.preview = null" />
          <span v-else class="flex size-10 items-center justify-center rounded-md bg-surface-2 text-muted">
            <span class="material-symbols-outlined text-[22px]">{{ item.status === 'rejected' ? 'block' : fileIcon(item.name) }}</span>
          </span>
        </span>

        <!-- Name and state -->
        <div class="min-w-0 flex-1">
          <a
            v-if="item.status === 'done'"
            :href="item.is_image ? item.url : item.download_url"
            :target="item.is_image ? '_blank' : undefined"
            rel="noopener"
            class="block truncate text-sm font-medium text-fg hover:text-accent-fg hover:underline"
          >{{ item.name }}<span class="sr-only">{{ item.is_image ? ' (opens in a new tab)' : ' (downloads)' }}</span></a>
          <p v-else class="truncate text-sm font-medium text-fg">{{ item.name }}</p>

          <div v-if="item.status === 'uploading'" class="mt-1.5 flex items-center gap-2">
            <div
              class="h-1 flex-1 overflow-hidden rounded-full bg-surface-2"
              role="progressbar" :aria-valuenow="Math.round(item.progress * 100)" aria-valuemin="0" aria-valuemax="100" :aria-label="`Uploading ${item.name}`"
            >
              <div class="h-full rounded-full bg-accent transition-[width] duration-150 ease-out" :style="{ width: `${Math.round(item.progress * 100)}%` }"></div>
            </div>
            <span class="w-9 text-right text-xs tabular-nums text-muted">{{ Math.round(item.progress * 100) }}%</span>
          </div>
          <p v-else-if="item.error" class="text-xs text-danger">{{ item.error }}</p>
          <p v-else-if="item.status === 'preparing'" class="text-xs text-muted">Getting it ready…</p>
          <p v-else-if="item.status === 'queued'" class="text-xs text-muted">{{ formatBytes(item.size) }} · {{ taskId ? 'Waiting…' : 'Uploads when you create the task' }}</p>
          <p v-else class="text-xs text-muted">{{ meta(item) }}</p>
        </div>

        <!-- Actions -->
        <div class="flex shrink-0 items-center gap-1 text-sm">
          <template v-if="item.status === 'done'">
            <span v-if="confirmingKey === item.key" class="flex items-center gap-2">
              <span class="hidden sm:inline text-fg">Remove for everyone?</span>
              <button type="button" class="rounded-md bg-danger px-2.5 py-1 font-semibold text-bg hover:bg-danger/90 disabled:opacity-60" :disabled="removingKey === item.key" @click="remove(item)">
                {{ removingKey === item.key ? 'Removing…' : 'Remove' }}
              </button>
              <button type="button" class="px-1 text-muted hover:text-fg" @click="confirmingKey = null">Keep</button>
            </span>
            <template v-else>
              <a :href="item.download_url" class="flex size-10 items-center justify-center rounded-md text-muted hover:bg-surface-2 hover:text-fg" :aria-label="`Download ${item.name}`" title="Download">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">download</span>
              </a>
              <button
                v-if="item.can?.delete" type="button"
                class="flex size-10 items-center justify-center rounded-md text-muted hover:bg-danger/10 hover:text-danger disabled:opacity-50"
                :disabled="disabled" :aria-label="`Remove ${item.name}`" title="Remove"
                @click="confirmingKey = item.key"
              >
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">delete</span>
              </button>
            </template>
          </template>
          <button v-else-if="item.status === 'failed' && taskId" type="button" class="rounded-md px-2 py-1 font-medium text-accent-fg hover:bg-accent/10" @click="retry(item)">Retry</button>
          <button
            v-if="item.status !== 'done'" type="button"
            class="flex size-10 items-center justify-center rounded-md text-muted hover:bg-surface-2 hover:text-fg"
            :aria-label="item.status === 'uploading' ? `Cancel uploading ${item.name}` : `Remove ${item.name} from the list`"
            :title="item.status === 'uploading' ? 'Cancel' : 'Remove'"
            @click="drop(item)"
          >
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
          </button>
        </div>
      </li>
    </ul>

    <!-- Choose or drop -->
    <div
      v-if="!readonly"
      :class="[
        'flex flex-col items-center justify-center gap-1 rounded-lg border border-dashed px-4 py-4 text-center transition-colors',
        dragging ? 'border-accent bg-accent/10' : 'border-border',
        disabled ? 'opacity-60' : '',
      ]"
      @dragenter.prevent="dragging = !disabled"
      @dragover.prevent="dragging = !disabled"
      @dragleave.self="dragging = false"
      @drop.prevent="onDrop"
    >
      <p class="text-sm text-fg">
        <span class="hidden sm:inline">Drop files here, paste a screenshot, or </span>
        <button type="button" class="font-semibold text-accent-fg hover:underline disabled:no-underline" :disabled="disabled" @click="input?.click()">
          <span class="sm:hidden">Add files</span><span class="hidden sm:inline">choose files</span>
        </button>
      </p>
      <p class="text-xs text-muted">Images, PDFs, Office documents, text or CSV · up to 4 MB each · big photos are made smaller</p>
      <input ref="input" type="file" multiple :accept="ATTACHMENT_ACCEPT" class="sr-only" tabindex="-1" aria-hidden="true" @change="onPick" />
    </div>
    <p v-if="notice" role="alert" class="text-xs text-danger">{{ notice }}</p>
  </div>
</template>
