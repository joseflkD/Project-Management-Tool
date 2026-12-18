<template>
  <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden p-4">
    <div aria-hidden="true" class="pointer-events-none absolute left-1/2 top-[-12rem] h-[32rem] w-[48rem] -translate-x-1/2 rounded-full bg-accent/20 blur-3xl"></div>

    <div class="relative w-full max-w-[420px] flex flex-col gap-8">
      <div class="flex justify-center">
        <BrandLogo :size="40" />
      </div>

      <div class="rounded-2xl border border-border bg-surface p-8 shadow-xl shadow-black/5 flex flex-col gap-6">
        <!-- The link is broken, expired or already used -->
        <template v-if="!token || !email || linkError">
          <div class="flex flex-col items-center gap-3 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-warning/15 text-warning">
              <span class="material-symbols-outlined" aria-hidden="true">link_off</span>
            </span>
            <h1 class="text-2xl font-bold tracking-tight text-fg">This link doesn't work</h1>
            <p class="text-sm text-muted">
              {{ linkError || "It's missing part of the address. Open the link from the email again, or ask for a new one." }}
            </p>
          </div>
          <NuxtLink :to="{ path: '/forgot-password', query: email ? { email } : {} }" class="btn-primary w-full">Send a new link</NuxtLink>
        </template>

        <template v-else>
          <div class="text-center">
            <h1 class="text-2xl font-bold tracking-tight text-fg">Choose a new password</h1>
            <p class="mt-1 text-sm text-muted">For <span class="font-medium text-fg">{{ email }}</span>. You'll be logged out on your other devices.</p>
          </div>

          <div v-if="error" class="rounded-lg border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger" role="alert">
            {{ error }}
          </div>

          <form class="flex flex-col gap-5" @submit.prevent="save">
            <!-- Lets password managers save the new password against the right account -->
            <input :value="email" type="email" autocomplete="username" class="hidden" readonly tabindex="-1" aria-hidden="true" />

            <div class="flex flex-col gap-2">
              <label class="field-label" for="password">New password</label>
              <div class="relative">
                <input
                  id="password"
                  v-model="password"
                  :type="showPassword ? 'text' : 'password'"
                  autocomplete="new-password"
                  placeholder="At least 8 characters"
                  minlength="8"
                  required
                  class="field-input pr-11"
                  :aria-invalid="!!passwordError"
                  :aria-describedby="passwordError ? 'password-error' : undefined"
                />
                <button
                  type="button"
                  class="absolute right-1 top-1/2 -translate-y-1/2 inline-flex size-10 items-center justify-center rounded-md text-muted hover:text-fg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                  :aria-label="showPassword ? 'Hide password' : 'Show password'"
                  @click="showPassword = !showPassword"
                >
                  <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ showPassword ? 'visibility_off' : 'visibility' }}</span>
                </button>
              </div>
              <p v-if="passwordError" id="password-error" class="text-sm text-danger">{{ passwordError }}</p>
            </div>

            <button type="submit" :disabled="loading" class="btn-primary w-full">
              <span v-if="loading" class="material-symbols-outlined text-[18px] animate-spin" aria-hidden="true">progress_activity</span>
              {{ loading ? 'Saving...' : 'Set new password' }}
            </button>
          </form>
        </template>
      </div>

      <p class="text-center text-sm text-muted">
        <NuxtLink to="/login" class="font-medium text-accent-fg hover:underline">Back to log in</NuxtLink>
      </p>
    </div>
  </div>
</template>

<script setup>
definePageMeta({ layout: 'auth' })
useHead({ title: 'Reset password – Tasklane' })

const { request } = useApi()
const { forget } = useAuth()
const route = useRoute()

const token = typeof route.query.token === 'string' ? route.query.token : ''
const email = typeof route.query.email === 'string' ? route.query.email : ''

const password = ref('')
const showPassword = ref(false)
const loading = ref(false)
const error = ref(null)
const passwordError = ref(null)
const linkError = ref(null)

async function save() {
  loading.value = true
  error.value = null
  passwordError.value = null
  try {
    await request('/auth/reset-password', {
      method: 'POST',
      body: { token, email, password: password.value, password_confirmation: password.value },
    })
    // Every session of this account was just logged out, this browser's included
    forget()
    await navigateTo({ path: '/login', query: { reset: '1', email } })
  } catch (e) {
    const errors = validationErrors(e)
    if (errors.token) linkError.value = errors.token
    else if (errors.password) passwordError.value = errors.password
    else error.value = e?.status === 429 ? 'Too many tries. Wait a minute, then try again.' : e?.data?.message || "Couldn't save the new password. Try again."
  } finally {
    loading.value = false
  }
}
</script>
