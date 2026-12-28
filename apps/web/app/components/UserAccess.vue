<!--
  Someone's access, under their row on the Users page: account role,
  customers, projects, password reset, and turning their account off. Changes save
  straight away; ones that give a lot of access, or take something with them,
  ask first.
  Emits `updated` with the person, `removed` once an invitation is
  cancelled, `invited` after sending it again, and `say` with what happened.
-->
<script setup>
const props = defineProps({
  person:    { type: Object, required: true },
  projects:  { type: Array, required: true }, // to add them to: [{ id, name, color }]
  onlyAdmin: { type: Boolean, default: false },
})
const emit = defineEmits(['updated', 'removed', 'invited', 'say'])

const { request } = useApi()
const { fetchUser } = useAuth()

const busy = ref(false)
const asking = ref(null) // { text, yes, run }
const redraw = ref(0)    // puts a select back to what's saved
const name = computed(() => (props.person.is_me ? 'You' : props.person.name))
const free = computed(() => props.projects.filter(p => !props.person.projects.some(mine => mine.id === p.id)))
const root = ref(null)

/** Runs a change and reports it. Returns whether it worked. */
async function act(run, fallback) {
  if (busy.value) return false
  busy.value = true
  try {
    await run()
    loadChanges()
    return true
  } catch (e) {
    emit('say', e?.statusCode === 429 ? 'Too many tries. Wait a minute and try again.' : Object.values(validationErrors(e))[0] ?? fallback, { failed: true })
    return false
  } finally {
    busy.value = false
    asking.value = null
    redraw.value++
    await nextTick()
    // The button that did it may be gone: keep keyboard focus here
    if (document.activeElement === document.body) root.value?.focus()
  }
}

let askedFrom = null
async function ask(question) {
  askedFrom = document.activeElement?.id
  asking.value = question
  await nextTick()
  root.value?.querySelector('[data-yes]')?.focus()
}
async function answer(yes) {
  if (yes) await asking.value.run()
  asking.value = null
  redraw.value++
  await nextTick()
  // The question is gone, and what it was about may be too
  if (root.value) (document.getElementById(askedFrom) ?? root.value).focus()
}

const updateAccount = body => request(`/users/${props.person.id}`, { method: 'PATCH', body })

function changeRole(role) {
  const { is_me: me, name: who } = props.person
  ask({
    text: role === 'admin'
      ? `Make ${who} an admin? They'll be able to open every project and manage everyone here.`
      : me ? "Stop being an admin? You won't be able to open this page any more." : `Make ${who} a member? They'll only see the projects they're on.`,
    yes: role === 'admin' ? 'Make admin' : 'Make member',
    run: () => act(async () => {
      const updated = await updateAccount({ role })
      if (me) {
        await fetchUser()
        return navigateTo('/dashboard')
      }
      emit('updated', updated)
      emit('say', `${who} is now ${role === 'admin' ? 'an admin' : 'a member'}.`)
    }, "Couldn't change the role. Please try again."),
  })
}

const setCustomers = customers => act(async () => {
  emit('updated', await updateAccount({ customers }))
  emit('say', `${props.person.name} ${{ none: "can't see customers any more", view: 'can now view customers', edit: 'can now view and edit customers' }[customers]}.`)
}, "Couldn't change their access to customers. Please try again.")

const setActive = active => act(async () => {
  emit('updated', await updateAccount({ active }))
  emit('say', active ? `${props.person.name} can log in again.` : `${props.person.name} is deactivated and has been logged out. Their tasks and comments are still there.`)
}, `Couldn't ${active ? 'reactivate' : 'deactivate'} the account. Please try again.`)

const sendReset = () => act(async () => {
  const { emailed } = await request(`/users/${props.person.id}/password-reset`, { method: 'POST' })
  if (emailed) emit('say', `Emailed ${props.person.email} a link to choose a new password.`)
  else emit('say', "The email couldn't be sent. Please try again later.", { failed: true })
}, "Couldn't send the link. Please try again.")

const resend = () => act(async () => {
  const sent = await request(`/users/${props.person.id}/invitation`, { method: 'POST' })
  emit('updated', sent.user)
  emit('invited', sent)
}, "Couldn't send the invitation again. Please try again.")

const cancelInvitation = () => ask({
  text: `Cancel the invitation to ${props.person.email}? The link they were sent stops working.`,
  yes: 'Cancel invitation',
  run: () => act(async () => {
    await request(`/users/${props.person.id}/invitation`, { method: 'DELETE' })
    emit('say', `Cancelled the invitation to ${props.person.email}.`)
    emit('removed', props.person)
  }, "Couldn't cancel the invitation. Please try again."),
})

// Projects
const withProjects = projects => emit('updated', { ...props.person, projects: [...projects].sort((a, b) => a.name.localeCompare(b.name)) })

function setProjectRole(project, role) {
  const run = () => act(async () => {
    const { unassigned } = await request(`/projects/${project.id}/members/${props.person.id}`, { method: 'PATCH', body: { role } })
    withProjects(props.person.projects.map(p => (p.id === project.id ? { ...p, role } : p)))
    const tasks = unassigned ? ` ${unassigned === 1 ? 'An open task they had is' : `${unassigned} open tasks they had are`} now nobody's.` : ''
    emit('say', `${name.value} ${props.person.is_me ? 'are' : 'is'} now a ${role} on ${project.name}.${tasks}`)
  }, "Couldn't change the role. Please try again.")
  if (role !== 'viewer') return run()
  ask({
    text: `Make ${props.person.is_me ? 'yourself' : props.person.name} a viewer on ${project.name}? Viewers see everything and change nothing. Open tasks they have there go back to nobody.`,
    yes: 'Make viewer', run,
  })
}

const removeFrom = project => ask({
  text: `Remove ${props.person.is_me ? 'yourself' : props.person.name} from ${project.name}? Tasks they have there go back to nobody.`,
  yes: 'Remove',
  run: () => act(async () => {
    await request(`/projects/${project.id}/members/${props.person.id}`, { method: 'DELETE' })
    withProjects(props.person.projects.filter(p => p.id !== project.id))
    emit('say', `${name.value} ${props.person.is_me ? 'are' : 'is'} no longer on ${project.name}.`)
  }, `Couldn't remove them from ${project.name}. Please try again.`),
})

const adding = reactive({ project: '', role: 'member' })
async function addTo() {
  const project = free.value.find(p => p.id === Number(adding.project))
  const { role } = adding
  if (!project) return
  const ok = await act(async () => {
    await request(`/projects/${project.id}/members`, { method: 'POST', body: { email: props.person.email, role } })
    withProjects([...props.person.projects, { ...project, role }])
    emit('say', `${name.value} ${props.person.is_me ? 'are' : 'is'} now a ${role} on ${project.name}.`)
  }, `Couldn't add them to ${project.name}. Please try again.`)
  if (!ok) return
  Object.assign(adding, { project: '', role: 'member' })
  await nextTick()
  ;(document.getElementById(`add-${props.person.id}`) ?? root.value)?.focus()
}

// What has changed before, and who did it
const changes = ref(null)
const showChanges = ref(false)
const changesFailed = ref(false)
async function loadChanges() {
  if (!showChanges.value) return
  changesFailed.value = false
  try {
    changes.value = await request(`/users/${props.person.id}/changes`)
  } catch {
    changesFailed.value = true
  }
}
function toggleChanges() {
  showChanges.value = !showChanges.value
  loadChanges()
}
</script>

<template>
  <div ref="root" tabindex="-1" class="space-y-6 pb-6 pt-1 text-sm text-fg outline-none sm:pl-[54px]" :aria-label="`${person.name}'s access`" role="group">
    <div>
      <label :for="`role-${person.id}`" class="field-label mb-1.5 block">Account role</label>
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <select :id="`role-${person.id}`" :key="redraw" class="field-input filter" :disabled="onlyAdmin || busy" :aria-describedby="`role-help-${person.id}`" @change="changeRole($event.target.value)">
          <option value="member" :selected="person.role === 'member'">Member</option>
          <option value="admin" :selected="person.role === 'admin'">Admin</option>
        </select>
        <p :id="`role-help-${person.id}`" class="text-muted">
          {{ onlyAdmin ? "The only admin, so this can't change" : person.role === 'admin' ? 'Opens every project and this page' : "Sees the projects they're on" }}
        </p>
      </div>
    </div>

    <div>
      <label :for="`customers-${person.id}`" class="field-label mb-1.5 block">Customers</label>
      <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
        <select :id="`customers-${person.id}`" :key="redraw" class="field-input filter" :disabled="person.role === 'admin' || busy" :aria-describedby="`customers-help-${person.id}`" @change="setCustomers($event.target.value)">
          <option v-for="(label, value) in { none: 'No access', view: 'Can view', edit: 'Can view and edit' }" :key="value" :value="value" :selected="person.customers === value">{{ label }}</option>
        </select>
        <p :id="`customers-help-${person.id}`" class="text-muted">
          {{ person.role === 'admin' ? 'Admins can always edit customers' : person.customers === 'none' ? "Doesn't see the Customers page" : 'Includes TINs, contact details and files' }}
        </p>
      </div>
    </div>

    <div>
      <h3 class="field-label">Projects</h3>
      <p v-if="!person.projects.length" class="mt-1.5 text-muted">Not on any yet.</p>
      <ul v-else class="mt-1 divide-y divide-border">
        <li v-for="p in person.projects" :key="p.id" :class="['flex min-h-14 items-center gap-2.5 py-1', laneClass(p.color)]">
          <span class="size-[9px] shrink-0 rounded-full bg-lane-strong" aria-hidden="true"></span>
          <NuxtLink :to="`/projects/${p.id}`" class="min-w-0 flex-1 truncate font-medium underline-offset-4 hover:underline">{{ p.name }}</NuxtLink>
          <span v-if="p.role === 'owner'" class="px-3 text-muted">Owner</span>
          <template v-else>
            <select :id="`on-${person.id}-${p.id}`" :key="redraw" class="field-input filter" :aria-label="`Role on ${p.name}`" :disabled="busy" @change="setProjectRole(p, $event.target.value)">
              <option v-for="r in PROJECT_ROLES" :key="r.value" :value="r.value" :selected="r.value === p.role">{{ r.label }}</option>
            </select>
            <button :id="`off-${person.id}-${p.id}`" type="button" class="flex size-11 shrink-0 items-center justify-center rounded-lg text-muted hover:bg-danger/10 hover:text-danger focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg" :aria-label="`Remove from ${p.name}`" title="Remove" :disabled="busy" @click="removeFrom(p)">
              <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
            </button>
          </template>
        </li>
      </ul>
      <form v-if="free.length && person.status !== 'deactivated'" class="mt-2 flex flex-wrap items-center gap-2" @submit.prevent="addTo">
        <select :id="`add-${person.id}`" v-model="adding.project" class="field-input filter" aria-label="Add to a project" :disabled="busy">
          <option value="">Add to a project</option>
          <option v-for="p in free" :key="p.id" :value="p.id">{{ p.name }}</option>
        </select>
        <template v-if="adding.project">
          <select v-model="adding.role" class="field-input filter" aria-label="Role there" :disabled="busy">
            <option v-for="r in PROJECT_ROLES" :key="r.value" :value="r.value">{{ r.label }}</option>
          </select>
          <button type="submit" class="btn-secondary" :disabled="busy">Add</button>
        </template>
      </form>
    </div>

    <div v-if="asking" class="rounded-[10px] bg-surface-2 px-4 py-3" role="group" aria-label="Are you sure?" @keydown.esc="answer(false)">
      <p :id="`ask-${person.id}`" class="max-w-xl [overflow-wrap:anywhere]">{{ asking.text }}</p>
      <div class="mt-2.5 flex flex-wrap gap-2">
        <button type="button" data-yes class="btn-primary" :aria-describedby="`ask-${person.id}`" :disabled="busy" @click="answer(true)">{{ busy ? 'Saving…' : asking.yes }}</button>
        <button type="button" class="btn-secondary" :disabled="busy" @click="answer(false)">No, go back</button>
      </div>
    </div>

    <div v-else class="flex flex-wrap items-center gap-2">
      <template v-if="person.status === 'invited'">
        <button type="button" class="btn-secondary" :disabled="busy" @click="resend">Resend invitation</button>
        <button :id="`cancel-${person.id}`" type="button" class="btn-secondary !text-danger" :disabled="busy" @click="cancelInvitation">Cancel invitation</button>
      </template>
      <template v-else-if="person.status === 'deactivated'">
        <button type="button" class="btn-secondary" :disabled="busy" @click="setActive(true)">Reactivate account</button>
        <p class="text-muted">They can't log in. Their work is still there.</p>
      </template>
      <template v-else>
        <button type="button" class="btn-secondary" :disabled="busy" @click="sendReset">Send password reset</button>
        <button v-if="!person.is_me" type="button" class="btn-secondary !text-danger" :disabled="busy" @click="setActive(false)">Deactivate account</button>
        <p class="text-muted">{{ person.is_me ? "You can't deactivate yourself" : 'Deactivating signs them out and keeps their work' }}</p>
      </template>
    </div>

    <div>
      <button type="button" class="link-button -ml-2" :aria-expanded="showChanges" @click="toggleChanges">{{ showChanges ? 'Hide access history' : 'Access history' }}</button>
      <template v-if="showChanges">
        <p v-if="changesFailed" class="text-muted">Couldn't load it. <button type="button" class="link-button" @click="loadChanges">Try again</button></p>
        <p v-else-if="changes && !changes.length" class="text-muted">Nothing has changed since this page was added.</p>
        <ol v-else-if="changes" class="space-y-2">
          <li v-for="c in changes" :key="c.id" class="[overflow-wrap:anywhere]">
            {{ describeAccessChange(c) }}<span class="text-muted"><template v-if="c.by && c.type !== 'joined'"> by {{ c.by }}</template>, <time :datetime="c.created_at" :title="fullTime(c.created_at)">{{ timeAgo(c.created_at) }}</time></span>
          </li>
        </ol>
      </template>
    </div>
  </div>
</template>
