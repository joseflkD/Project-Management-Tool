<template>
  <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden p-4">
    <div aria-hidden="true" class="pointer-events-none absolute left-1/2 top-[-12rem] h-[32rem] w-[48rem] -translate-x-1/2 rounded-full bg-accent/20 blur-3xl"></div>

    <div class="relative w-full max-w-[420px] flex flex-col gap-8">
      <div class="flex justify-center">
        <BrandLogo :size="40" />
      </div>

      <div class="rounded-2xl border border-border bg-surface p-8 shadow-xl shadow-black/5 flex flex-col gap-6">
        <!-- Sent -->
        <template v-if="sentTo">
          <div class="flex flex-col items-center gap-3 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-accent/15 text-accent-fg">
              <span class="material-symbols-outlined" aria-hidden="true">mark_email_read</span>
            </span>
            <h1 class="text-2xl font-bold tracking-tight text-fg">Check your email</h1>
            <p class="text-sm text-muted">
              If there's a Tasklane account for <span class="font-medium text-fg">{{ sentTo }}</span>, we've sent it a link to choose a new password. The link works for an hour.
            </p>
          </div>
          <p class="rounded-lg bg-surface-2 px-4 py-3 text-sm text-muted">
            Nothing after a few minutes? Check your spam folder, and that the address is the one you signed up with.
          </p>
          <button type="button" class="btn-secondary w-full" @click="sentTo = null">Use a different email</button>
        </template>

        <!-- Ask for a link -->
        <template v-else>
          <div class="text-center">
            <h1 class="text-2xl font-bold tracking-tight text-fg">Forgot your password?</h1>
            <p class="mt-1 text-sm text-muted">Enter your email and we'll send you a link to choose a new one.</p>
          </div>

          <div v-if="error" class="rounded-lg border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger" role="alert">
            {{ error }}
          </div>

          <form class="flex flex-col gap-5" @submit.prevent="send">
            <div class="flex flex-col gap-2">
              <label class="field-label" for="email">Email address</label>
              <input id="email" v-model="email" type="email" autocomplete="email" placeholder="name@company.com" required class="field-input" />
            </div>

            <button type="submit" :disabled="loading" class="btn-primary w-full">
              <span v-if="loading" class="material-symbols-outlined text-[18px] animate-spin" aria-hidden="true">progress_activity</span>
              {{ loading ? 'Sending...' : 'Send reset link' }}
            </button>
          </form>
        </template>
      </div>

      <p class="text-center text-sm text-muted">
        Remembered it?
        <NuxtLink :to="{ path: '/login', query: email ? { email } : {} }" class="ml-1 font-medium text-accent-fg hover:underline">Back to log in</NuxtLink>
      </p>
    </div>
  </div>
</template>

<script setup>
definePageMeta({ layout: 'auth' })
useHead({ title: 'Forgot password – Tasklane' })

const { request } = useApi()
const route = useRoute()

const email = ref(typeof route.query.email === 'string' ? route.query.email : '')
const sentTo = ref(null)
const loading = ref(false)
const error = ref(null)

async function send() {
  loading.value = true
  error.value = null
  try {
    await request('/auth/forgot-password', { method: 'POST', body: { email: email.value } })
    sentTo.value = email.value
  } catch (e) {
    error.value = e?.status === 429
      ? 'Too many tries. Wait a minute, then try again.'
      : validationErrors(e).email || e?.data?.message || "Couldn't send the link. Try again."
  } finally {
    loading.value = false
  }
}
</script>
