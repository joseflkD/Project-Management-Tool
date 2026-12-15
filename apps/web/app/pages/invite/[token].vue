<!--
  Where an invitation email's link lands. Shows what the invitation is for
  and the next step: log in or sign up with the invited email, then join.
-->
<script setup>
definePageMeta({ layout: 'auth' })
useHead({ title: 'Project invitation – Tasklane' })

const route = useRoute()
const token = String(route.params.token)
const here = `/invite/${token}`
const { user, token: authToken, fetchUser, logout } = useAuth()
const { request } = useApi()

const { data: invite, error, pending } = useFetch(`/invitations/${encodeURIComponent(token)}`, {
  baseURL: useRuntimeConfig().public.apiBase,
  headers: { Accept: 'application/json' },
})

// Who's here, if anyone
const checkedLogin = ref(false)
onMounted(async () => {
  if (authToken.value && !user.value) await fetchUser()
  checkedLogin.value = true
})

const sameEmail = computed(() => user.value && invite.value && user.value.email === invite.value.email)
const authQuery = computed(() => ({ redirect: here, email: invite.value?.email }))

const joining = ref(false)
const joinError = ref('')
async function join() {
  joining.value = true
  joinError.value = ''
  try {
    const { project_id } = await request(`/invitations/${encodeURIComponent(token)}/accept`, { method: 'POST' })
    useMyTaskCounts().refresh()
    await navigateTo(`/projects/${project_id}`)
  } catch (e) {
    joinError.value = e?.data?.message || "Couldn't join the project. Try again."
    joining.value = false
  }
}

async function switchAccount() {
  await logout()
}
</script>

<template>
  <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden p-4">
    <div aria-hidden="true" class="pointer-events-none absolute left-1/2 top-[-12rem] h-[32rem] w-[48rem] -translate-x-1/2 rounded-full bg-accent/20 blur-3xl"></div>

    <div class="relative w-full max-w-[440px] flex flex-col gap-8">
      <div class="flex justify-center">
        <BrandLogo :size="40" />
      </div>

      <div class="rounded-2xl border border-border bg-surface p-8 shadow-xl shadow-black/5 flex flex-col gap-6 text-center">
        <!-- Loading -->
        <div v-if="pending || !checkedLogin" class="space-y-3" aria-busy="true">
          <div class="mx-auto size-14 animate-pulse rounded-2xl bg-surface-2"></div>
          <div class="mx-auto h-6 w-3/4 animate-pulse rounded bg-surface-2"></div>
          <div class="mx-auto h-4 w-1/2 animate-pulse rounded bg-surface-2"></div>
        </div>

        <!-- Not a valid link -->
        <template v-else-if="error || !invite">
          <span class="material-symbols-outlined mx-auto text-5xl text-muted" aria-hidden="true">link_off</span>
          <div>
            <h1 class="text-2xl font-bold tracking-tight text-fg">This invitation isn't valid</h1>
            <p class="mt-2 text-sm text-muted">
              {{ error?.statusCode === 404 ? "It may have been cancelled, already used, or replaced by a newer one. Ask the person who invited you to send it again." : "We couldn't open this invitation right now. Try again in a moment." }}
            </p>
          </div>
          <NuxtLink :to="user ? '/dashboard' : '/login'" class="btn-secondary justify-center">{{ user ? 'Go to your dashboard' : 'Log in' }}</NuxtLink>
        </template>

        <template v-else>
          <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-accent/10 font-mono text-lg font-bold text-accent-fg">{{ invite.project.key }}</span>
          <div>
            <h1 class="text-2xl font-bold tracking-tight text-fg">Join {{ invite.project.name }}</h1>
            <p class="mt-2 text-sm text-muted">
              <template v-if="invite.invited_by">{{ invite.invited_by }} invited <span class="font-medium text-fg">{{ invite.email }}</span> to work on this project in Tasklane.</template>
              <template v-else><span class="font-medium text-fg">{{ invite.email }}</span> has been invited to work on this project in Tasklane.</template>
            </p>
          </div>

          <!-- Expired -->
          <p v-if="invite.expired" class="rounded-lg border border-warning/30 bg-warning/10 px-4 py-3 text-sm text-warning" role="alert">
            This invitation has expired. Ask {{ invite.invited_by ?? 'the person who invited you' }} to resend it.
          </p>

          <!-- Logged in as the invited email -->
          <template v-else-if="sameEmail">
            <p v-if="joinError" class="rounded-lg border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger" role="alert">{{ joinError }}</p>
            <button type="button" class="btn-primary justify-center !py-3" :disabled="joining" @click="join">
              {{ joining ? 'Joining…' : `Join ${invite.project.name}` }}
            </button>
          </template>

          <!-- Logged in as someone else -->
          <template v-else-if="user">
            <p class="rounded-lg border border-warning/30 bg-warning/10 px-4 py-3 text-sm text-fg" role="alert">
              You're logged in as <span class="font-medium">{{ user.email }}</span>. This invitation is for <span class="font-medium">{{ invite.email }}</span>.
            </p>
            <button type="button" class="btn-primary justify-center" @click="switchAccount">Log out and continue as {{ invite.email }}</button>
            <NuxtLink to="/dashboard" class="text-sm text-muted hover:text-fg">Back to your dashboard</NuxtLink>
          </template>

          <!-- Logged out -->
          <template v-else>
            <NuxtLink v-if="invite.has_account" :to="{ path: '/login', query: authQuery }" class="btn-primary justify-center !py-3">Log in to join</NuxtLink>
            <template v-else>
              <NuxtLink :to="{ path: '/signup', query: authQuery }" class="btn-primary justify-center !py-3">Create your account</NuxtLink>
              <p class="text-xs text-muted">
                Use {{ invite.email }} so the invitation finds you.
                Already have an account with it? <NuxtLink :to="{ path: '/login', query: authQuery }" class="font-medium text-accent-fg hover:underline">Log in</NuxtLink>
              </p>
            </template>
          </template>
        </template>
      </div>
    </div>
  </div>
</template>
