<template>
  <div class="min-h-screen flex flex-col lg:flex-row">

    <!-- Left: what Tasklane looks like -->
    <div class="hidden w-1/2 flex-col justify-center gap-10 rounded-r-[24px] bg-side px-14 py-12 lg:flex">
      <BrandLogo on-side />
      <h1 class="max-w-xl text-[48px] font-[680] leading-[1.06] tracking-[-0.02em] text-white">See what's late, what's next and who has it.</h1>
      <ul class="max-w-lg rounded-[18px] bg-bg px-6 py-4" aria-hidden="true">
        <li v-for="t in sample" :key="t.title" :class="['flex min-h-14 items-center gap-4 text-fg', laneClass(t.color)]">
          <span class="size-5 shrink-0 rounded-full border-[1.75px] border-muted"></span>
          <span class="flex-1 font-medium">{{ t.title }}</span>
          <StageBar :status="t.status" silent />
          <span :class="['w-20 text-right text-sm', t.late ? 'font-semibold text-danger' : 'text-muted']">{{ t.due }}</span>
        </li>
      </ul>
    </div>

    <!-- Right: signup form -->
    <div class="flex w-full lg:w-1/2 flex-col justify-center px-4 py-12 sm:px-6 lg:px-20 xl:px-24">
      <div class="mx-auto w-full max-w-sm">

        <!-- Logo (small screens) -->
        <div class="mb-8 lg:hidden">
          <BrandLogo :size="36" />
        </div>

        <!-- Header -->
        <div class="mb-8 flex flex-col gap-2">
          <h1 class="text-[36px] font-semibold leading-tight tracking-[-0.02em] text-fg">Create your account</h1>
          <p class="text-sm text-muted">{{ forInvite ? 'Create your account with the email you were invited at, then join the project.' : 'Set up your workspace in under a minute.' }}</p>
        </div>

        <!-- Error -->
        <div v-if="error" class="mb-5 rounded-lg border border-danger/25 bg-danger/10 px-4 py-3 text-sm text-danger">
          {{ error }}
        </div>

        <!-- Form -->
        <form class="flex flex-col gap-5" @submit.prevent="signup">
          <div class="flex flex-col gap-2">
            <label class="field-label" for="name">Full name</label>
            <input id="name" v-model="name" type="text" autocomplete="name" placeholder="Jane Doe" required class="field-input" />
          </div>

          <div class="flex flex-col gap-2">
            <label class="field-label" for="email">Email address</label>
            <input id="email" v-model="email" type="email" autocomplete="email" placeholder="name@company.com" required class="field-input" />
          </div>

          <div class="flex flex-col gap-2">
            <label class="field-label" for="password">Password</label>
            <div class="relative">
              <input
                id="password"
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="new-password"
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
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ showPassword ? 'visibility_off' : 'visibility' }}</span>
              </button>
            </div>
          </div>

          <!-- Terms -->
          <label class="flex items-center gap-2 text-sm text-muted">
            <input v-model="agree" type="checkbox" class="rounded border-muted bg-bg text-accent-fg focus:ring-accent/40" />
            I agree to the terms
          </label>

          <button type="submit" :disabled="loading || !agree" class="btn-primary w-full">
            <span v-if="loading" class="material-symbols-outlined text-[18px] animate-spin" aria-hidden="true">progress_activity</span>
            {{ loading ? 'Creating account...' : 'Create account' }}
          </button>
        </form>

        <SocialLoginButtons v-if="features.socialLogin" class="mt-6" />

        <!-- Footer -->
        <p class="mt-8 text-center text-sm text-muted">
          Already have an account?
          <NuxtLink :to="loginLink" class="ml-1 font-medium text-accent-fg hover:underline">Log in</NuxtLink>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
definePageMeta({ layout: 'auth' })
useHead({ title: 'Create your account – Tasklane' })

const { register } = useAuth()
const { features } = useAppConfig()
const router = useRouter()
const route = useRoute()
const redirect = safeRedirect(route.query.redirect)
const forInvite = redirect.startsWith('/invite/')
const loginLink = computed(() => ({ path: '/login', query: route.query.redirect ? { redirect, email: email.value || undefined } : {} }))

const name = ref('')
const email = ref(typeof route.query.email === 'string' ? route.query.email : '')
const password = ref('')
const showPassword = ref(false)
const agree = ref(false)
const loading = ref(false)
const error = ref(null)

// Sample tasks in the left panel
const sample = [
  { color: 'amber', title: 'Book the venue', status: 'review', due: '1 day late', late: true },
  { color: 'blue', title: 'Draft the invitation', status: 'in_progress', due: 'Today' },
  { color: 'teal', title: 'Order the prints', status: 'todo', due: 'Tomorrow' },
]

async function signup() {
  if (!agree.value) return
  loading.value = true
  error.value = null
  try {
    await register(name.value, email.value, password.value)
    router.push(redirect)
  } catch (e) {
    error.value = e.data?.message || 'Registration failed. Please try again.'
  } finally {
    loading.value = false
  }
}
</script>
