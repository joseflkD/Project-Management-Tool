<!--
  Who is on a project. The owner adds people by email (people without an
  account are emailed an invitation), manages pending invitations and
  removes people; anyone else can leave. Emits `changed` with the updated
  project, or `left` after the user leaves.
-->
<script setup>
const props = defineProps({
  open:    { type: Boolean, default: false },
  project: { type: Object, required: true },
})
const emit = defineEmits(['close', 'changed', 'left'])

const { request } = useApi()
const { user } = useAuth()

const canManage = computed(() => props.project.can?.update)
const members = computed(() => [...(props.project.members ?? [])].sort((a, b) =>
  (a.role === 'owner' ? -1 : b.role === 'owner' ? 1 : a.name.localeCompare(b.name))))

const email = ref('')
const adding = ref(false)
const addError = ref('')
const added = ref('')
const addedWarn = ref(false) // invited, but the email didn't go
const confirming = ref(null) // member id awaiting "Remove?" / "Leave?" confirmation
const removing = ref(null)
const error = ref('')
const inviteBusy = ref(null) // invitation id being resent or cancelled
const copied = ref(null)
const busy = computed(() => adding.value || !!removing.value || !!inviteBusy.value)
const invitations = computed(() => props.project.invitations ?? [])

watch(() => props.open, (open) => {
  if (!open) return
  email.value = ''
  addError.value = ''
  added.value = ''
  addedWarn.value = false
  confirming.value = null
  error.value = ''
  copied.value = null
})

function inviteMessage(invited, again = false) {
  addedWarn.value = !invited.emailed
  return invited.emailed
    ? `${again ? 'Sent the invitation to' : 'Invited'} ${invited.email} by email${again ? ' again' : ''}.`
    : `Invited ${invited.email}, but the email couldn't be sent. Copy their link below and send it yourself.`
}

async function add() {
  adding.value = true
  addError.value = ''
  added.value = ''
  try {
    const updated = await request(`/projects/${props.project.id}/members`, { method: 'POST', body: { email: email.value.trim() } })
    addedWarn.value = false
    added.value = updated.invited ? inviteMessage(updated.invited) : `${updated.added?.name ?? 'They'} joined the project.`
    email.value = ''
    emit('changed', updated)
  } catch (e) {
    addError.value = validationErrors(e).email
      || (e?.statusCode === 429 ? 'Too many tries. Wait a minute and try again.' : 'Could not add them. Please try again.')
  } finally {
    adding.value = false
  }
}

async function resend(invitation) {
  inviteBusy.value = invitation.id
  error.value = ''
  try {
    const updated = await request(`/projects/${props.project.id}/invitations/${invitation.id}/resend`, { method: 'POST' })
    added.value = inviteMessage(updated.invited, true)
    emit('changed', updated)
  } catch (e) {
    error.value = e?.statusCode === 429 ? 'Too many tries. Wait a minute and try again.' : `Could not resend the invitation to ${invitation.email}.`
  } finally {
    inviteBusy.value = null
  }
}

async function cancel(invitation) {
  inviteBusy.value = invitation.id
  error.value = ''
  try {
    const updated = await request(`/projects/${props.project.id}/invitations/${invitation.id}`, { method: 'DELETE' })
    confirming.value = null
    emit('changed', updated)
  } catch {
    error.value = `Could not cancel the invitation to ${invitation.email}.`
  } finally {
    inviteBusy.value = null
  }
}

async function copyLink(invitation) {
  try {
    await navigator.clipboard.writeText(invitation.url)
    copied.value = invitation.id
    setTimeout(() => { if (copied.value === invitation.id) copied.value = null }, 2000)
  } catch {
    error.value = "Couldn't copy the link. Your browser may have blocked it."
  }
}

function expiryText(invitation) {
  if (invitation.expired) return 'Expired. Resend it for a new link'
  const days = Math.ceil((new Date(invitation.expires_at) - Date.now()) / 86400000)
  return `Link works for ${days} more ${days === 1 ? 'day' : 'days'}`
}

async function remove(member) {
  removing.value = member.id
  error.value = ''
  const leaving = member.id === user.value?.id
  try {
    const updated = await request(`/projects/${props.project.id}/members/${member.id}`, { method: 'DELETE' })
    confirming.value = null
    if (leaving && !updated) emit('left')
    else emit('changed', updated)
  } catch {
    error.value = leaving ? 'Could not leave the project. Please try again.' : `Could not remove ${member.name}. Please try again.`
  } finally {
    removing.value = null
  }
}
</script>

<template>
  <AppModal :open="open" title="Members" :persistent="busy" @close="emit('close')">
    <form v-if="canManage" class="mb-5 flex flex-col gap-1.5" novalidate @submit.prevent="add">
      <label for="member-email" class="field-label">Add or invite someone</label>
      <div class="flex gap-2">
        <input
          id="member-email"
          v-model="email"
          type="email"
          autocomplete="off"
          class="field-input flex-1"
          placeholder="name@company.com"
          :aria-invalid="!!addError"
          aria-describedby="member-email-help"
        />
        <button type="submit" class="btn-primary !py-2.5 shrink-0" :disabled="busy || !email.trim()">
          <span v-if="adding" class="material-symbols-outlined animate-spin text-[18px]" aria-hidden="true">progress_activity</span>
          {{ adding ? 'Adding…' : 'Add' }}
        </button>
      </div>
      <p v-if="addError" class="text-xs text-danger" role="alert">{{ addError }}</p>
      <p v-else-if="added" :class="['text-xs', addedWarn ? 'text-warning' : 'text-success']" role="status">{{ added }}</p>
      <p v-else id="member-email-help" class="text-xs text-muted">People with an account join straight away; anyone else gets an email invitation. Members can see the project and add and edit its tasks.</p>
    </form>

    <p v-if="error" role="alert" class="mb-3 rounded-lg border border-danger/30 bg-danger/10 px-3 py-2 text-sm text-danger">{{ error }}</p>

    <ul class="divide-y divide-border rounded-xl border border-border">
      <li v-for="m in members" :key="m.id" class="flex flex-wrap items-center gap-3 px-4 py-3">
        <span :class="['flex size-9 shrink-0 items-center justify-center rounded-full text-xs font-semibold', m.role === 'owner' ? 'bg-accent text-white' : 'bg-surface-2 text-fg']">{{ initials(m.name) }}</span>
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-medium text-fg">
            {{ m.name }}<span v-if="m.id === user?.id" class="text-muted font-normal"> (you)</span>
          </p>
          <p class="truncate text-xs text-muted">{{ m.email }}</p>
        </div>

        <span v-if="m.role === 'owner'" class="rounded-md border border-accent/20 bg-accent/10 px-2 py-0.5 text-[11px] font-semibold text-accent-fg">Owner</span>

        <template v-else-if="canManage || m.id === user?.id">
          <span v-if="confirming === m.id" class="flex items-center gap-2 text-sm">
            <span class="text-fg">{{ m.id === user?.id ? 'Leave?' : 'Remove?' }}</span>
            <button type="button" class="rounded-md bg-danger px-2.5 py-1 text-xs font-semibold text-white hover:bg-danger/90 disabled:opacity-60" :disabled="busy" @click="remove(m)">
              {{ removing === m.id ? '…' : 'Yes' }}
            </button>
            <button type="button" class="text-xs text-muted hover:text-fg" :disabled="busy" @click="confirming = null">No</button>
          </span>
          <button
            v-else
            type="button"
            class="rounded-md px-2 py-1 text-xs font-medium text-muted hover:bg-danger/10 hover:text-danger transition-colors"
            :aria-label="m.id === user?.id ? 'Leave this project' : `Remove ${m.name}`"
            :disabled="busy"
            @click="confirming = m.id"
          >
            {{ m.id === user?.id ? 'Leave' : 'Remove' }}
          </button>
        </template>
      </li>
    </ul>

    <!-- Pending invitations (owner only) -->
    <template v-if="canManage && invitations.length">
      <h3 class="mb-2 mt-5 text-xs font-semibold uppercase tracking-wide text-muted">Invited · {{ invitations.length }}</h3>
      <ul class="divide-y divide-border rounded-xl border border-dashed border-border">
        <li v-for="inv in invitations" :key="inv.id" class="flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3">
          <span class="flex size-9 shrink-0 items-center justify-center rounded-full border border-dashed border-border text-muted">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">mail</span>
          </span>
          <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-medium text-fg">{{ inv.email }}</p>
            <p :class="['truncate text-xs', inv.expired ? 'text-warning' : 'text-muted']">{{ expiryText(inv) }}</p>
          </div>

          <span v-if="confirming === `inv-${inv.id}`" class="flex items-center gap-2 text-sm">
            <span class="text-fg">Cancel invite?</span>
            <button type="button" class="rounded-md bg-danger px-2.5 py-1 text-xs font-semibold text-white hover:bg-danger/90 disabled:opacity-60" :disabled="busy" @click="cancel(inv)">
              {{ inviteBusy === inv.id ? '…' : 'Yes' }}
            </button>
            <button type="button" class="text-xs text-muted hover:text-fg" :disabled="busy" @click="confirming = null">No</button>
          </span>
          <span v-else class="flex items-center gap-1">
            <button v-if="!inv.expired" type="button" class="rounded-md px-2 py-1 text-xs font-medium text-muted transition-colors hover:bg-surface-2 hover:text-fg" :aria-label="`Copy the invitation link for ${inv.email}`" @click="copyLink(inv)">
              {{ copied === inv.id ? 'Copied' : 'Copy link' }}
            </button>
            <button type="button" class="rounded-md px-2 py-1 text-xs font-medium text-muted transition-colors hover:bg-surface-2 hover:text-fg disabled:opacity-60" :aria-label="`Resend the invitation to ${inv.email}`" :disabled="busy" @click="resend(inv)">
              {{ inviteBusy === inv.id ? 'Sending…' : 'Resend' }}
            </button>
            <button type="button" class="rounded-md px-2 py-1 text-xs font-medium text-muted transition-colors hover:bg-danger/10 hover:text-danger" :aria-label="`Cancel the invitation to ${inv.email}`" :disabled="busy" @click="confirming = `inv-${inv.id}`">
              Cancel
            </button>
          </span>
        </li>
      </ul>
    </template>

    <p class="mt-3 text-xs text-muted">
      {{ canManage ? 'Removing someone unassigns their tasks in this project.' : 'Only the owner can add or remove people.' }}
    </p>
  </AppModal>
</template>
