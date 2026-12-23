<!--
  Search in the menu: tasks and projects you can see, by task code (TL-12),
  task title, or project name or key (GET /search).

  A WAI-ARIA combobox: type, then ↑/↓ to pick a result and Enter to open it;
  Escape clears, then leaves. "/" or Ctrl+K focuses it from anywhere.
  Below lg it's an icon button that opens the field over the top bar.
-->
<script setup>
const props = defineProps({ compact: Boolean }) // the minimized side menu: an icon there too

const { request } = useApi()
const router = useRouter()

const input = ref(null)
const icon = ref(null)       // the button that opens the field
const query = ref('')
const results = ref(null)     // { tasks, projects } for `searched`
const searched = ref('')
const loading = ref(false)
const failed = ref(false)
const open = ref(false)       // results panel
const active = ref(-1)        // index into `options`
const popped = ref(false)     // from the icon: over the header on phones, beside the menu when it's minimized

const MIN_LENGTH = 2
const listId = 'global-search-results'

// Results in the order they're shown, for the arrow keys
const options = computed(() => [
  ...(results.value?.tasks ?? []).map(t => ({ kind: 'task', id: `search-task-${t.id}`, item: t, to: `/projects/${t.project.id}?task=${t.id}` })),
  ...(results.value?.projects ?? []).map(p => ({ kind: 'project', id: `search-project-${p.id}`, item: p, to: `/projects/${p.id}` })),
])
const taskOptions = computed(() => options.value.filter(o => o.kind === 'task'))
const projectOptions = computed(() => options.value.filter(o => o.kind === 'project'))
const indexOf = (option) => options.value.indexOf(option)

// Ask the API a moment after typing stops; ignore answers that arrive late
let timer = null
let latest = 0
watch(query, (value) => {
  clearTimeout(timer)
  const q = value.trim()
  active.value = -1
  if (q.length < MIN_LENGTH) {
    results.value = null
    searched.value = ''
    loading.value = false
    failed.value = false
    return
  }
  loading.value = true
  timer = setTimeout(() => search(q), 200)
})

async function search(q) {
  const id = ++latest
  try {
    const data = await request('/search', { query: { q } })
    if (id !== latest) return
    results.value = data
    searched.value = q
    failed.value = false
  } catch {
    if (id !== latest) return
    failed.value = true
  } finally {
    if (id === latest) loading.value = false
  }
}

const showPanel = computed(() => open.value && query.value.trim().length >= MIN_LENGTH)

function go(option) {
  if (!option) return
  close()
  query.value = ''
  router.push(option.to)
}

function close() {
  open.value = false
  active.value = -1
  if (popped.value) popped.value = false
}

function onKeydown(e) {
  const count = options.value.length
  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
    e.preventDefault()
    open.value = true
    if (!count) return
    const step = e.key === 'ArrowDown' ? 1 : -1
    active.value = active.value < 0 ? (step > 0 ? 0 : count - 1) : (active.value + step + count) % count
    document.getElementById(options.value[active.value].id)?.scrollIntoView({ block: 'nearest' })
  } else if (e.key === 'Enter') {
    e.preventDefault()
    // Enter with nothing picked opens the first result
    go(options.value[active.value] ?? options.value[0])
  } else if (e.key === 'Escape') {
    e.preventDefault()
    if (query.value) {
      query.value = ''
    } else {
      close()
      if (props.compact) icon.value?.focus()
      else input.value?.blur()
    }
  }
}

// Leaving the field (and its results) closes the panel
function onFocusOut(e) {
  if (!e.currentTarget.contains(e.relatedTarget)) close()
}

// "/" or Ctrl/Cmd+K focuses the search, unless you're typing somewhere else
async function focusSearch() {
  popped.value = props.compact || window.matchMedia('(max-width: 1023px)').matches
  await nextTick()
  input.value?.focus()
  input.value?.select()
}
function onGlobalKeydown(e) {
  const typing = e.target.closest?.('input, textarea, select, [contenteditable="true"]')
  if ((e.key === 'k' && (e.ctrlKey || e.metaKey)) || (e.key === '/' && !typing && !e.ctrlKey && !e.metaKey && !e.altKey)) {
    if (document.querySelector('[role="dialog"][aria-modal="true"]')) return // a dialog is open
    e.preventDefault()
    focusSearch()
  }
}
onMounted(() => window.addEventListener('keydown', onGlobalKeydown))
onBeforeUnmount(() => {
  window.removeEventListener('keydown', onGlobalKeydown)
  clearTimeout(timer)
})

// A different page closes everything
const route = useRoute()
watch(() => route.fullPath, () => { open.value = false; popped.value = false })
</script>

<template>
  <div :class="['flex justify-end lg:w-full', compact && 'lg:relative lg:justify-center']">
    <!-- Phones and the minimized menu: an icon that opens the field -->
    <button
      v-if="!popped || compact"
      ref="icon"
      type="button"
      class="inline-flex size-11 items-center justify-center rounded-[10px] text-white transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
      :class="!compact && 'lg:hidden'"
      aria-label="Search" :data-tip="popped ? undefined : 'Search'"
      @mousedown="popped && $event.preventDefault()"
      @click="popped ? close() : focusSearch()"
    >
      <span class="material-symbols-outlined text-[22px]" aria-hidden="true">search</span>
    </button>

    <div
      :class="[
        popped ? 'fixed inset-x-0 top-0 z-50 flex h-16 items-center gap-2 bg-bg px-4 sm:px-8' : ['relative hidden w-full', !compact && 'lg:block'],
        popped && compact && 'lg:absolute lg:inset-x-auto lg:-top-2.5 lg:left-full lg:ml-3 lg:w-[26rem] lg:rounded-2xl lg:border lg:border-border lg:bg-surface lg:px-2.5 lg:shadow-xl lg:shadow-black/20',
      ]"
      @focusout="onFocusOut"
    >
      <label class="relative block w-full">
        <span class="sr-only">Search tasks and projects</span>
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-muted" :class="!compact && 'lg:text-white'">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">search</span>
        </span>
        <input
          ref="input"
          v-model="query"
          type="search"
          role="combobox"
          autocomplete="off"
          spellcheck="false"
          :aria-expanded="showPanel"
          :aria-controls="listId"
          aria-autocomplete="list"
          :aria-activedescendant="active >= 0 ? options[active]?.id : undefined"
          placeholder="Search"
          class="min-h-11 w-full rounded-[10px] border border-border bg-bg py-2 pl-10 pr-10 text-sm text-fg placeholder:text-muted transition-colors focus:border-accent focus:outline-none focus:ring-1 focus:ring-accent"
          :class="!compact && 'lg:border-transparent lg:bg-white/10 lg:text-white lg:placeholder:text-white/85 lg:focus:border-white lg:focus:ring-white'"
          @focus="open = true"
          @input="open = true"
          @keydown="onKeydown"
        />
        <kbd v-if="!query" class="pointer-events-none absolute inset-y-0 right-2 my-auto hidden h-6 items-center rounded-md border border-border px-1.5 font-sans text-xs text-muted md:flex" :class="compact ? '' : 'lg:border-white/40 lg:text-white'" aria-hidden="true">/</kbd>
      </label>
      <button
        v-if="popped"
        type="button"
        class="shrink-0 rounded-lg px-2 py-2 text-sm font-medium text-muted hover:text-fg"
        @click="query = ''; close()"
      >
        Cancel
      </button>

      <!-- Results -->
      <div
        v-show="showPanel"
        :class="[
          'absolute z-50 mt-2 text-fg max-h-[min(70vh,480px)] overflow-y-auto overscroll-contain rounded-2xl border border-border bg-surface p-1 shadow-xl shadow-black/20',
          popped ? ['inset-x-3 top-full', compact && 'lg:inset-x-0'] : 'left-0 top-full w-[26rem]',
        ]"
      >
        <ul :id="listId" role="listbox" aria-label="Search results">
          <template v-if="taskOptions.length">
            <li role="presentation" class="px-3 pb-1 pt-2 text-xs font-semibold text-muted">Tasks</li>
            <li
              v-for="option in taskOptions"
              :id="option.id"
              :key="option.id"
              role="option"
              :aria-selected="indexOf(option) === active"
              :class="['flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2', indexOf(option) === active ? 'bg-soft' : 'hover:bg-surface-2']"
              @mousedown.prevent
              @mousemove="active = indexOf(option)"
              @click="go(option)"
            >
              <span :class="['size-[9px] shrink-0 rounded-full bg-lane-strong', laneClass(option.item.project.color)]" aria-hidden="true"></span>
              <span class="min-w-0 flex-1">
                <span class="block truncate text-sm font-medium text-fg">{{ option.item.title }}</span>
                <span class="block truncate text-xs text-muted">
                  <span class="font-mono">{{ option.item.code }}</span> · {{ option.item.status_label }} · {{ option.item.project.name }}
                </span>
              </span>
            </li>
          </template>
          <template v-if="projectOptions.length">
            <li role="presentation" class="px-3 pb-1 pt-2 text-xs font-semibold text-muted">Projects</li>
            <li
              v-for="option in projectOptions"
              :id="option.id"
              :key="option.id"
              role="option"
              :aria-selected="indexOf(option) === active"
              :class="['flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2', indexOf(option) === active ? 'bg-soft' : 'hover:bg-surface-2']"
              @mousedown.prevent
              @mousemove="active = indexOf(option)"
              @click="go(option)"
            >
              <ProjectKey :project="option.item" />
              <span class="min-w-0 flex-1 truncate text-sm font-medium text-fg">{{ option.item.name }}</span>
            </li>
          </template>
        </ul>
        <p v-if="failed" class="px-3 py-3 text-sm text-danger">Search isn't working right now. Please try again.</p>
        <p v-else-if="!options.length && loading" class="px-3 py-3 text-sm text-muted">Searching…</p>
        <p v-else-if="!options.length && searched" class="px-3 py-3 text-sm text-muted">No tasks or projects match “{{ searched }}”.</p>
      </div>

      <!-- Tells screen readers how many results there are -->
      <p class="sr-only" role="status" aria-live="polite">
        <template v-if="showPanel && searched && !loading">
          {{ options.length ? `${options.length} ${options.length === 1 ? 'result' : 'results'}` : 'No results' }}
        </template>
      </p>
    </div>
  </div>
</template>
