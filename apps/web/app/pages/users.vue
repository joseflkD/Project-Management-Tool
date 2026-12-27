<!--
  For admins: everyone with an account, what they can get to and whether
  they can log in. Opening someone shows their access, to change it.
-->
<script setup>
definePageMeta({ middleware: ['auth', 'admin'] })
useHead({ title: 'Users – Tasklane' })

const { request } = useApi()
// Browser only: "5m ago" and the dates are in your own time zone
const { data, pending, error, refresh } = useFetch('/users', {
  baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders(), server: false, deep: true,
})
const users = computed(() => data.value?.users ?? [])
const onlyAdmin = computed(() => {
  const admins = users.value.filter(u => u.role === 'admin' && u.status === 'active')
  return admins.length === 1 ? admins[0].id : null
})

const STATUSES = { active: 'Active', invited: 'Invited', deactivated: 'Deactivated' }
const summary = computed(() => Object.keys(STATUSES)
  .map(s => [users.value.filter(u => u.status === s).length, s])
  .filter(([n]) => n).map(([n, s]) => `${n} ${s}`).join(', '))

const search = ref('')
const role = ref('')
const status = ref('')
const visible = computed(() => {
  const q = search.value.trim().toLowerCase()
  return users.value
    .filter(u => (!role.value || u.role === role.value) && (!status.value || u.status === status.value)
      && (!q || u.name.toLowerCase().includes(q) || u.email.toLowerCase().includes(q)))
    .sort((a, b) => Number(b.is_me) - Number(a.is_me)) // you first, then A–Z as the API sends them
})
function clearFilters() {
  search.value = role.value = status.value = ''
}

function lastHere(u) {
  if (u.status === 'invited') return u.invitation_expired ? 'Invitation expired' : `Invited ${timeAgo(u.invited_at)}`
  if (u.status === 'deactivated') return 'Deactivated'
  return u.last_active_at ? `Active ${timeAgo(u.last_active_at)}` : 'No recent activity'
}

// What just happened, for everything done on this page
const notice = ref(null) // { text, failed, url }
const copied = ref(false)
function say(text, { failed = false, url = null } = {}) {
  copied.value = false
  notice.value = { text, failed, url }
}
async function copyLink() {
  try {
    await navigator.clipboard.writeText(notice.value.url)
    copied.value = true
  } catch {
    window.prompt('Copy this link:', notice.value.url)
  }
}
function sayInvited({ user, emailed, url }) {
  if (emailed) say(`Emailed an invitation to ${user.email}.`)
  else say(`${user.email} is invited, but the email couldn't be sent. Send them this link yourself.`, { url })
}

const openId = ref(null)
function replace(user) {
  const i = users.value.findIndex(u => u.id === user.id)
  if (i !== -1) data.value.users[i] = user
}
async function removed(user) {
  data.value.users = users.value.filter(u => u.id !== user.id)
  await nextTick()
  document.getElementById('users-heading')?.focus() // its row is gone
}

// Inviting
const inviting = ref(false)
const invite = reactive({ email: '', role: 'member', saving: false, error: '' })
async function startInvite() {
  Object.assign(invite, { email: '', role: 'member', error: '' })
  inviting.value = true
  await nextTick()
  document.getElementById('invite-email')?.focus()
}
async function stopInvite() {
  inviting.value = false
  await nextTick()
  document.getElementById('invite-button')?.focus()
}
async function sendInvite() {
  invite.saving = true
  invite.error = ''
  try {
    const sent = await request('/users', { method: 'POST', body: { email: invite.email.trim(), role: invite.role } })
    clearFilters()
    await refresh()
    openId.value = sent.user.id // to add them to projects
    sayInvited(sent)
    await stopInvite()
  } catch (e) {
    invite.error = validationErrors(e).email
      ?? (e?.statusCode === 429 ? 'Too many tries. Wait a minute and try again.' : "Couldn't send the invitation. Please try again.")
  } finally {
    invite.saving = false
  }
}
</script>

<template>
  <div class="page">
    <div class="max-w-[960px]">
      <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
        <div>
          <h1 id="users-heading" tabindex="-1" class="page-title outline-none">Users</h1>
          <p class="mt-1 min-h-6 text-base text-muted">{{ summary }}</p>
        </div>
        <button v-if="!inviting" id="invite-button" type="button" class="btn-primary" @click="startInvite">Invite someone</button>
      </div>

      <form v-if="inviting" class="card mt-5" novalidate @submit.prevent="sendInvite" @keydown.esc="stopInvite">
        <h2 class="section-title">Invite someone</h2>
        <div class="mt-3 flex flex-wrap items-end gap-3">
          <div class="min-w-0 flex-1 basis-60">
            <label for="invite-email" class="field-label mb-1.5 block">Email</label>
            <input
              id="invite-email" v-model="invite.email" type="email" autocomplete="off" class="field-input min-h-11" placeholder="name@company.com"
              :aria-invalid="!!invite.error" :aria-describedby="invite.error ? 'invite-error' : 'invite-help'"
            />
          </div>
          <div>
            <label for="invite-role" class="field-label mb-1.5 block">Account role</label>
            <select id="invite-role" v-model="invite.role" class="field-input filter" aria-describedby="invite-help">
              <option value="member">Member</option>
              <option value="admin">Admin</option>
            </select>
          </div>
          <div class="flex gap-2">
            <button type="submit" class="btn-primary" :disabled="invite.saving || !invite.email.trim()">{{ invite.saving ? 'Sending…' : 'Send invitation' }}</button>
            <button type="button" class="link-button" :disabled="invite.saving" @click="stopInvite">Close</button>
          </div>
        </div>
        <p v-if="invite.error" id="invite-error" role="alert" class="mt-2 text-sm text-danger">{{ invite.error }}</p>
        <p v-else id="invite-help" class="mt-2 text-sm text-muted">
          {{ invite.role === 'admin' ? 'Admins can open every project and manage everyone here.' : 'Members see the projects they’re on, and can create their own.' }}
          You can add them to projects next.
        </p>
      </form>

      <div class="mt-5 flex flex-wrap items-center gap-2">
        <label class="w-full sm:w-72">
          <span class="sr-only">Search by name or email</span>
          <input v-model="search" type="search" class="field-input min-h-11 !py-2" placeholder="Search by name or email" />
        </label>
        <select v-model="role" aria-label="Role" class="field-input filter">
          <option value="">All roles</option>
          <option value="admin">Admins</option>
          <option value="member">Members</option>
        </select>
        <select v-model="status" aria-label="Status" class="field-input filter">
          <option value="">Any status</option>
          <option v-for="(label, s) in STATUSES" :key="s" :value="s">{{ label }}</option>
        </select>
      </div>

      <!-- Always in the page, so screen readers hear it change, and in view however far down you are -->
      <div role="status" class="sticky top-3 z-10">
        <div v-if="notice" :class="['mt-4 flex border shadow-lg shadow-black/10 flex-wrap items-center gap-x-3 gap-y-1 rounded-[10px] px-4 py-1.5 text-sm', notice.failed ? 'border-danger/40 bg-bg text-danger' : 'border-border bg-soft text-fg']">
          <p class="min-w-0 flex-1 basis-60 py-1.5 [overflow-wrap:anywhere]">{{ notice.text }}</p>
          <button v-if="notice.url" type="button" class="link-button" @click="copyLink">{{ copied ? 'Copied' : 'Copy link' }}</button>
          <button type="button" class="link-button" @click="notice = null">Dismiss</button>
        </div>
      </div>

      <div v-if="error && !data" class="card mt-5">
        <p class="section-title">Couldn't load the users.</p>
        <button type="button" class="btn-secondary mt-4" @click="refresh()">Try again</button>
      </div>
      <div v-else-if="!data" class="card mt-5 space-y-3" :aria-busy="pending">
        <div v-for="n in 4" :key="n" class="h-12 animate-pulse rounded-[10px] bg-surface-2"></div>
      </div>
      <p v-else-if="!visible.length" class="mt-7 text-base text-muted">No one matches. <button type="button" class="link-button" @click="clearFilters">Clear filters</button></p>

      <ul v-else class="card mt-5 divide-y divide-border !py-1">
        <li v-for="u in visible" :key="u.id">
          <h2>
            <button
              type="button" class="-mx-2 flex min-h-[68px] w-[calc(100%+1rem)] items-center gap-3.5 rounded-[10px] px-2 py-2.5 text-left focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-fg"
              :aria-expanded="openId === u.id" :aria-controls="`user-${u.id}`" @click="openId = openId === u.id ? null : u.id"
            >
              <span :class="['flex size-10 shrink-0 items-center justify-center rounded-full text-sm font-semibold', u.is_me ? 'bg-soft text-accent-fg' : 'bg-surface-2 text-fg', u.status === 'deactivated' && 'opacity-50']" aria-hidden="true">
                <span v-if="u.status === 'invited'" class="material-symbols-outlined text-[20px]">mail</span><template v-else>{{ initials(u.name) }}</template>
              </span>
              <span class="min-w-0 flex-1 sm:flex sm:items-center sm:gap-4">
                <span class="block min-w-0 sm:flex-1">
                  <span class="block truncate text-base font-semibold text-fg">{{ u.name }}<span v-if="u.is_me" class="font-normal text-muted"> (you)</span></span>
                  <span v-if="u.name !== u.email" class="block truncate text-sm text-muted">{{ u.email }}</span>
                </span>
                <span class="mt-0.5 flex gap-x-3 text-sm sm:mt-0 sm:contents">
                  <span :class="['shrink-0 sm:w-20', u.role === 'admin' ? 'font-semibold text-fg' : 'text-muted']">{{ u.role === 'admin' ? 'Admin' : 'Member' }}</span>
                  <span :class="['truncate sm:w-40 sm:shrink-0', u.status === 'active' ? 'text-muted' : 'text-fg']">{{ lastHere(u) }}</span>
                </span>
              </span>
              <span :class="['material-symbols-outlined shrink-0 text-[22px] text-muted', openId === u.id && 'rotate-180']" aria-hidden="true">expand_more</span>
            </button>
          </h2>
          <UserAccess
            v-if="openId === u.id" :id="`user-${u.id}`" :person="u" :projects="data.projects" :only-admin="onlyAdmin === u.id"
            @updated="replace" @removed="removed" @invited="sayInvited" @say="say"
          />
        </li>
      </ul>
    </div>
  </div>
</template>
