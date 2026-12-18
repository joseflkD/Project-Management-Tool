<template>
  <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden p-4">
    <!-- Soft violet glow behind the card -->
    <div aria-hidden="true" class="pointer-events-none absolute left-1/2 top-[-12rem] h-[32rem] w-[48rem] -translate-x-1/2 rounded-full bg-accent/20 blur-3xl"></div>

    <div class="relative w-full max-w-[420px] flex flex-col gap-8">
      <!-- Logo -->
      <div class="flex justify-center">
        <BrandLogo :size="40" />
      </div>

      <!-- Login Card -->
      <div class="rounded-2xl border border-border bg-surface p-8 shadow-xl shadow-black/5 flex flex-col gap-6">
        <!-- Header -->
        <div class="text-center">
          <h1 class="text-2xl font-bold tracking-tight text-fg">Welcome back</h1>
          <p class="mt-1 text-sm text-muted">{{ forInvite ? 'Log in to accept your invitation.' : 'Log in to pick up where your team left off.' }}</p>
        </div>

        <!-- Error -->
        <div v-if="notice && !error" class="rounded-lg border border-success/25 bg-success/10 px-4 py-3 text-sm text-success" role="status">
          {{ notice }}
        </div>
        <div v-if="error" class="rounded-lg border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger">
          {{ error }}
        </div>

        <!-- Form -->
        <form class="flex flex-col gap-5" @submit.prevent="login">
          <!-- Email -->
          <div class="flex flex-col gap-2">
            <label class="field-label" for="email">Email address</label>
            <input
              id="email"
              v-model="email"
              type="email"
              autocomplete="email"
              placeholder="name@company.com"
              required
              class="field-input"
            />
          </div>

          <!-- Password -->
          <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between">
              <label class="field-label" for="password">Password</label>
              <NuxtLink v-if="features.passwordReset" :to="{ path: '/forgot-password', query: email ? { email } : {} }" class="text-sm font-medium text-accent-fg hover:underline">Forgot password?</NuxtLink>
            </div>
            <div class="relative">
              <input
                id="password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                placeholder="••••••••"
                required
                class="field-input pr-11"
              />
              <button
                type="button"
                class="absolute right-1 top-1/2 -translate-y-1/2 inline-flex size-10 items-center justify-center rounded-md text-muted hover:text-fg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                @click="showPassword = !showPassword"
              >
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">
                  {{ showPassword ? 'visibility_off' : 'visibility' }}
                </span>
              </button>
            </div>
          </div>

          <!-- Remember me -->
          <label class="flex items-center gap-2 text-sm text-muted">
            <input v-model="rememberMe" type="checkbox" class="rounded border-border bg-surface-2 text-accent-fg focus:ring-accent/40" />
            Keep me logged in for 30 days
          </label>

          <!-- Submit -->
          <button type="submit" :disabled="loading" class="btn-primary w-full">
            <span v-if="loading" class="material-symbols-outlined text-[18px] animate-spin" aria-hidden="true">progress_activity</span>
            {{ loading ? 'Logging in...' : 'Log in' }}
          </button>
        </form>

        <SocialLoginButtons v-if="features.socialLogin" />
      </div>

      <!-- Footer -->
      <p class="text-center text-sm text-muted">
        New to Tasklane?
        <NuxtLink :to="signupLink" class="ml-1 font-medium text-accent-fg hover:underline">Create an account</NuxtLink>
      </p>
    </div>
  </div>
</template>

<script setup>
definePageMeta({ layout: 'auth' })
useHead({ title: 'Log in – Tasklane' })

const { login: authLogin } = useAuth()
const { features } = useAppConfig()
const router = useRouter()
const route = useRoute()
const notice = route.query.deleted === '1'
  ? 'Your account has been deleted.'
  : route.query.reset === '1' ? 'Your password has been changed. Log in with your new password.' : null
const redirect = safeRedirect(route.query.redirect)
const forInvite = redirect.startsWith('/invite/')
const signupLink = computed(() => ({ path: '/signup', query: route.query.redirect ? { redirect, email: email.value || undefined } : {} }))

const email = ref(typeof route.query.email === 'string' ? route.query.email : '')
const password = ref('')
const rememberMe = ref(false)
const showPassword = ref(false)
const loading = ref(false)
const error = ref(null)

async function login() {
  loading.value = true
  error.value = null
  try {
    await authLogin(email.value, password.value, rememberMe.value)
    router.push(redirect)
  } catch (e) {
    error.value = e.data?.message || 'Invalid email or password.'
  } finally {
    loading.value = false
  }
}
</script>
