<template>
  <div class="min-h-screen flex flex-col lg:flex-row">

    <!-- Left: brand panel -->
    <div class="relative hidden lg:flex w-1/2 flex-col justify-between overflow-hidden bg-gradient-to-br from-accent via-accent-hover to-[rgb(30_20_80)] p-12 text-white">
      <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-white/10 blur-3xl"></div>
      <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-black/20 blur-3xl"></div>

      <!-- Wordmark on the gradient -->
      <div class="relative flex items-center gap-2.5">
        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-white/15 ring-1 ring-white/25 backdrop-blur">
          <span class="material-symbols-outlined text-[22px]" aria-hidden="true">view_kanban</span>
        </span>
        <span class="text-xl font-bold tracking-tight">Tasklane</span>
      </div>

      <!-- Board mock -->
      <div class="relative mx-auto w-full max-w-md rounded-2xl bg-white/10 p-4 ring-1 ring-white/20 backdrop-blur-sm">
        <div class="grid grid-cols-3 gap-3">
          <div v-for="lane in mockLanes" :key="lane.title" class="flex flex-col gap-2 rounded-xl bg-black/15 p-2.5">
            <div class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/80">
              <span :class="['size-1.5 rounded-full', lane.dot]"></span>{{ lane.title }}
            </div>
            <div v-for="(w, i) in lane.cards" :key="i" class="rounded-lg bg-white/90 p-2 shadow-sm">
              <div class="h-1.5 rounded-full bg-accent/70" :style="{ width: w + '%' }"></div>
              <div class="mt-1.5 h-1.5 w-1/2 rounded-full bg-black/10"></div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pitch -->
      <div class="relative max-w-lg">
        <h1 class="text-4xl font-bold leading-tight tracking-tight">Every task in its lane.</h1>
        <p class="mt-3 text-lg leading-relaxed text-white/80">
          Plan the work, see who is on what and ship on time, without the busywork.
        </p>
        <ul class="mt-8 flex flex-col gap-3">
          <li v-for="item in highlights" :key="item.text" class="flex items-center gap-3 text-sm text-white/90">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/15">
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ item.icon }}</span>
            </span>
            {{ item.text }}
          </li>
        </ul>
      </div>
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
          <h1 class="text-3xl font-bold tracking-tight text-fg">Create your account</h1>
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
            <input v-model="agree" type="checkbox" class="rounded border-border bg-surface-2 text-accent-fg focus:ring-accent/40" />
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

// Left panel: what Tasklane does
const highlights = [
  { icon: 'view_kanban', text: 'Boards that follow your workflow, from backlog to shipped' },
  { icon: 'insights', text: 'Reports on what got done, and what is running late' },
  { icon: 'group', text: 'One place for the team to see who is on what' },
]

// Small board mock in the left panel
const mockLanes = [
  { title: 'To Do', dot: 'bg-white/60', cards: [80, 55] },
  { title: 'In Progress', dot: 'bg-white', cards: [65, 90, 45] },
  { title: 'Done', dot: 'bg-emerald-300', cards: [70] },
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
