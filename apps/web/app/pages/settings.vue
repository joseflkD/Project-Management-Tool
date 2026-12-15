<script setup>
definePageMeta({ middleware: 'auth' })
useHead({ title: 'Settings – Tasklane' })

const { user, forget } = useAuth()
const { request } = useApi()

/** Turn a failed request into { field: message } plus a general message. */
function problems(e, fallback) {
  if (e?.statusCode === 429) return { _: 'Too many attempts. Wait a minute and try again.' }
  const fields = validationErrors(e)
  return Object.keys(fields).length ? fields : { _: fallback }
}

/* ---------- Profile ---------- */
const profile = reactive({ name: '', email: '', current_password: '' })
const profileState = reactive({ saving: false, errors: {}, saved: false })
watch(user, (u) => {
  if (u) Object.assign(profile, { name: u.name, email: u.email, current_password: '' })
}, { immediate: true })
const emailChanging = computed(() => !!user.value && profile.email.trim().toLowerCase() !== user.value.email)
const profileDirty = computed(() => !!user.value && (profile.name.trim() !== user.value.name || emailChanging.value))

async function saveProfile() {
  Object.assign(profileState, { saving: true, errors: {}, saved: false })
  try {
    user.value = await request('/account/profile', {
      method: 'PATCH',
      body: { name: profile.name, email: profile.email, current_password: emailChanging.value ? profile.current_password : undefined },
    })
    profileState.saved = true
  } catch (e) {
    profileState.errors = problems(e, "Couldn't save your profile. Try again.")
  } finally {
    profileState.saving = false
  }
}

/* ---------- Password ---------- */
const pw = reactive({ current_password: '', password: '', password_confirmation: '' })
const pwState = reactive({ saving: false, errors: {}, done: null, show: false })
async function savePassword() {
  Object.assign(pwState, { saving: true, errors: {}, done: null })
  try {
    const { logged_out } = await request('/account/password', { method: 'PUT', body: { ...pw } })
    Object.assign(pw, { current_password: '', password: '', password_confirmation: '' })
    pwState.done = logged_out
      ? `Password changed. ${logged_out} other ${logged_out === 1 ? 'session was' : 'sessions were'} logged out.`
      : 'Password changed.'
    loadSessions()
  } catch (e) {
    pwState.errors = problems(e, "Couldn't change your password. Try again.")
  } finally {
    pwState.saving = false
  }
}

/* ---------- Appearance ---------- */
const colorMode = useColorMode()
const THEMES = [
  { value: 'system', label: 'System', icon: 'contrast', hint: 'Match your device' },
  { value: 'light', label: 'Light', icon: 'light_mode', hint: 'Always light' },
  { value: 'dark', label: 'Dark', icon: 'dark_mode', hint: 'Always dark' },
]

/* ---------- Sessions ---------- */
const sessions = ref([])
const sessionsState = reactive({ loading: true, error: '', busy: null })
async function loadSessions() {
  sessionsState.error = ''
  try {
    sessions.value = await request('/account/sessions')
  } catch {
    sessionsState.error = "Couldn't load your sessions."
  } finally {
    sessionsState.loading = false
  }
}
onMounted(loadSessions)
const others = computed(() => sessions.value.filter(s => !s.current))

async function endSession(s) {
  sessionsState.busy = s.id
  try {
    await request(`/account/sessions/${s.id}`, { method: 'DELETE' })
    sessions.value = sessions.value.filter(x => x.id !== s.id)
  } catch {
    sessionsState.error = "Couldn't log out that session. Try again."
  } finally {
    sessionsState.busy = null
  }
}
async function endOthers() {
  sessionsState.busy = 'others'
  try {
    await request('/account/sessions', { method: 'DELETE' })
    sessions.value = sessions.value.filter(s => s.current)
  } catch {
    sessionsState.error = "Couldn't log out your other sessions. Try again."
  } finally {
    sessionsState.busy = null
  }
}

function deviceIcon(name) {
  if (/iPhone|Android/.test(name)) return 'smartphone'
  if (/iPad/.test(name)) return 'tablet'
  if (name === 'Unknown device') return 'devices'
  return 'computer'
}
function ago(iso) {
  if (!iso) return 'never'
  const mins = Math.round((Date.now() - new Date(iso).getTime()) / 60000)
  if (mins < 2) return 'just now'
  if (mins < 60) return `${mins} minutes ago`
  const hours = Math.round(mins / 60)
  if (hours < 24) return `${hours} ${hours === 1 ? 'hour' : 'hours'} ago`
  const days = Math.round(hours / 24)
  if (days < 30) return `${days} ${days === 1 ? 'day' : 'days'} ago`
  return shortDate(iso)
}

/* ---------- Delete account ---------- */
const del = reactive({ open: false, password: '', confirm: '', busy: false, errors: {} })
const deleteReady = computed(() => del.password && del.confirm.trim().toLowerCase() === user.value?.email)
async function deleteAccount() {
  Object.assign(del, { busy: true, errors: {} })
  try {
    await request('/account', { method: 'DELETE', body: { password: del.password } })
    forget()
    await navigateTo('/login?deleted=1')
  } catch (e) {
    del.errors = problems(e, "Couldn't delete your account. Try again.")
    del.busy = false
  }
}
</script>

<template>
  <div class="p-6 lg:px-10 space-y-6 max-w-3xl">
    <div>
      <h1 class="text-3xl font-bold text-fg tracking-tight">Settings</h1>
      <p class="text-muted mt-1">Your profile, password, appearance and where you're logged in.</p>
    </div>

    <!-- Profile -->
    <section class="rounded-xl border border-border bg-surface p-6" aria-labelledby="profile-heading">
      <h2 id="profile-heading" class="font-semibold text-fg">Profile</h2>
      <p class="mb-5 text-sm text-muted">How you appear to your team.</p>
      <form class="space-y-4" novalidate @submit.prevent="saveProfile">
        <div class="flex items-center gap-4">
          <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-accent text-lg font-semibold text-white">{{ initials(profile.name || user?.name) }}</span>
          <div class="min-w-0 text-sm">
            <p class="font-medium text-fg">{{ user?.name }}</p>
            <p class="text-muted">{{ user?.role }}</p>
          </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="s-name" class="field-label">Name</label>
            <input id="s-name" v-model="profile.name" type="text" autocomplete="name" required maxlength="255" class="field-input" :aria-invalid="!!profileState.errors.name" @input="profileState.saved = false" />
            <p v-if="profileState.errors.name" class="mt-1 text-xs text-danger">{{ profileState.errors.name }}</p>
          </div>
          <div>
            <label for="s-email" class="field-label">Email</label>
            <input id="s-email" v-model="profile.email" type="email" autocomplete="email" required class="field-input" :aria-invalid="!!profileState.errors.email" @input="profileState.saved = false" />
            <p v-if="profileState.errors.email" class="mt-1 text-xs text-danger">{{ profileState.errors.email }}</p>
          </div>
        </div>
        <div v-if="emailChanging" class="sm:w-1/2 sm:pr-2">
          <label for="s-email-pw" class="field-label">Current password</label>
          <input id="s-email-pw" v-model="profile.current_password" type="password" autocomplete="current-password" class="field-input" :aria-invalid="!!profileState.errors.current_password" />
          <p v-if="profileState.errors.current_password" class="mt-1 text-xs text-danger">{{ profileState.errors.current_password }}</p>
          <p v-else class="mt-1 text-xs text-muted">Needed to change your email. You'll log in with the new one.</p>
        </div>
        <p v-if="profileState.errors._" class="text-sm text-danger" role="alert">{{ profileState.errors._ }}</p>
        <div class="flex items-center gap-3">
          <button type="submit" class="btn-primary" :disabled="!profileDirty || profileState.saving">{{ profileState.saving ? 'Saving…' : 'Save profile' }}</button>
          <p v-if="profileState.saved" class="flex items-center gap-1 text-sm text-success" role="status">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>Saved
          </p>
        </div>
      </form>
    </section>

    <!-- Password -->
    <section class="rounded-xl border border-border bg-surface p-6" aria-labelledby="password-heading">
      <h2 id="password-heading" class="font-semibold text-fg">Password</h2>
      <p class="mb-5 text-sm text-muted">Changing it logs you out everywhere else.</p>
      <form class="space-y-4" novalidate @submit.prevent="savePassword">
        <div class="sm:w-1/2 sm:pr-2">
          <label for="s-current" class="field-label">Current password</label>
          <input id="s-current" v-model="pw.current_password" :type="pwState.show ? 'text' : 'password'" autocomplete="current-password" class="field-input" :aria-invalid="!!pwState.errors.current_password" />
          <p v-if="pwState.errors.current_password" class="mt-1 text-xs text-danger">{{ pwState.errors.current_password }}</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="s-new" class="field-label">New password</label>
            <input id="s-new" v-model="pw.password" :type="pwState.show ? 'text' : 'password'" autocomplete="new-password" minlength="8" class="field-input" :aria-invalid="!!pwState.errors.password" aria-describedby="s-new-hint" />
            <p v-if="pwState.errors.password" class="mt-1 text-xs text-danger">{{ pwState.errors.password }}</p>
            <p v-else id="s-new-hint" class="mt-1 text-xs text-muted">At least 8 characters.</p>
          </div>
          <div>
            <label for="s-confirm" class="field-label">Confirm new password</label>
            <input id="s-confirm" v-model="pw.password_confirmation" :type="pwState.show ? 'text' : 'password'" autocomplete="new-password" class="field-input" />
          </div>
        </div>
        <label class="flex items-center gap-2 text-sm text-muted">
          <input v-model="pwState.show" type="checkbox" class="rounded border-border text-accent focus:ring-accent" />Show passwords
        </label>
        <p v-if="pwState.errors._" class="text-sm text-danger" role="alert">{{ pwState.errors._ }}</p>
        <div class="flex flex-wrap items-center gap-3">
          <button type="submit" class="btn-primary" :disabled="!pw.current_password || !pw.password || pwState.saving">{{ pwState.saving ? 'Changing…' : 'Change password' }}</button>
          <p v-if="pwState.done" class="flex items-center gap-1 text-sm text-success" role="status">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check_circle</span>{{ pwState.done }}
          </p>
        </div>
      </form>
    </section>

    <!-- Appearance -->
    <section class="rounded-xl border border-border bg-surface p-6" aria-labelledby="theme-heading">
      <h2 id="theme-heading" class="font-semibold text-fg">Appearance</h2>
      <p class="mb-5 text-sm text-muted">Saved in this browser.</p>
      <ClientOnly>
        <div class="grid grid-cols-3 gap-3" role="radiogroup" aria-labelledby="theme-heading">
          <button
            v-for="t in THEMES"
            :key="t.value"
            type="button"
            role="radio"
            :aria-checked="colorMode.preference === t.value"
            :class="[
              'flex flex-col items-center gap-1.5 rounded-xl border p-4 text-center transition-colors',
              colorMode.preference === t.value ? 'border-accent bg-accent/10 text-fg' : 'border-border text-muted hover:border-accent/40 hover:text-fg',
            ]"
            @click="colorMode.preference = t.value"
          >
            <span class="material-symbols-outlined text-2xl" aria-hidden="true">{{ t.icon }}</span>
            <span class="text-sm font-semibold">{{ t.label }}</span>
            <span class="hidden text-xs text-muted sm:block">{{ t.hint }}</span>
          </button>
        </div>
        <template #fallback><div class="h-[106px]"></div></template>
      </ClientOnly>
    </section>

    <!-- Sessions -->
    <section class="rounded-xl border border-border bg-surface p-6" aria-labelledby="sessions-heading">
      <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 id="sessions-heading" class="font-semibold text-fg">Where you're logged in</h2>
          <p class="text-sm text-muted">Log out anywhere you don't recognise, then change your password.</p>
        </div>
        <button v-if="others.length > 1" type="button" class="btn-secondary" :disabled="sessionsState.busy === 'others'" @click="endOthers">
          {{ sessionsState.busy === 'others' ? 'Logging out…' : `Log out ${others.length} other sessions` }}
        </button>
      </div>

      <div v-if="sessionsState.loading" class="space-y-2">
        <div v-for="n in 2" :key="n" class="h-14 animate-pulse rounded-lg bg-surface-2"></div>
      </div>
      <template v-else>
        <p v-if="sessionsState.error" class="mb-3 text-sm text-danger" role="alert">
          {{ sessionsState.error }} <button class="underline" @click="loadSessions">Try again</button>
        </p>
        <ul class="divide-y divide-border overflow-hidden rounded-xl border border-border">
          <li v-for="s in sessions" :key="s.id" class="flex items-center gap-3 px-4 py-3">
            <span class="material-symbols-outlined text-muted" aria-hidden="true">{{ deviceIcon(s.device) }}</span>
            <div class="min-w-0 flex-1">
              <p class="text-sm font-medium text-fg">
                {{ s.device }}
                <span v-if="s.current" class="ml-1.5 rounded border border-success/30 bg-success/10 px-1.5 py-0.5 text-[10px] font-semibold text-success">This browser</span>
              </p>
              <p class="text-xs text-muted">
                {{ s.current ? 'Active now' : `Last active ${ago(s.last_used_at ?? s.created_at)}` }} · logged in {{ shortDate(s.created_at) }}
              </p>
            </div>
            <button
              v-if="!s.current"
              type="button"
              class="rounded-lg px-2.5 py-1.5 text-sm font-medium text-danger hover:bg-danger/10 disabled:opacity-50"
              :disabled="sessionsState.busy === s.id"
              :aria-label="`Log out ${s.device}, logged in ${shortDate(s.created_at)}`"
              @click="endSession(s)"
            >{{ sessionsState.busy === s.id ? 'Logging out…' : 'Log out' }}</button>
          </li>
        </ul>
        <p v-if="!others.length" class="mt-3 text-xs text-muted">You're not logged in anywhere else.</p>
      </template>
    </section>

    <!-- Delete account -->
    <section class="rounded-xl border border-danger/30 bg-surface p-6" aria-labelledby="delete-heading">
      <h2 id="delete-heading" class="font-semibold text-fg">Delete account</h2>
      <p class="text-sm text-muted">
        This permanently deletes your account and the projects only you are on. Tasks assigned to you in other projects become unassigned. It can't be undone.
      </p>
      <button v-if="!del.open" type="button" class="mt-4 rounded-lg border border-danger/40 px-4 py-2 text-sm font-semibold text-danger hover:bg-danger/10" @click="del.open = true">
        Delete my account…
      </button>
      <form v-else class="mt-5 space-y-4" novalidate @submit.prevent="deleteAccount">
        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label for="d-pw" class="field-label">Your password</label>
            <input id="d-pw" v-model="del.password" type="password" autocomplete="current-password" class="field-input" :aria-invalid="!!del.errors.password" />
          </div>
          <div>
            <label for="d-confirm" class="field-label">Type your email to confirm</label>
            <input id="d-confirm" v-model="del.confirm" type="email" autocomplete="off" :placeholder="user?.email" class="field-input" />
          </div>
        </div>
        <p v-if="del.errors.password || del.errors._" class="text-sm text-danger" role="alert">{{ del.errors.password || del.errors._ }}</p>
        <div class="flex flex-wrap gap-3">
          <button type="submit" class="rounded-lg bg-danger px-4 py-2 text-sm font-semibold text-white hover:bg-danger/90 disabled:opacity-50" :disabled="!deleteReady || del.busy">
            {{ del.busy ? 'Deleting…' : 'Permanently delete my account' }}
          </button>
          <button type="button" class="btn-secondary" @click="Object.assign(del, { open: false, password: '', confirm: '', errors: {} })">Cancel</button>
        </div>
      </form>
    </section>
  </div>
</template>
