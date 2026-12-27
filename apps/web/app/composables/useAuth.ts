const TOKEN_COOKIE = 'sanctum_token'
const REMEMBER_ME_MAX_AGE = 60 * 60 * 24 * 30 // 30 days

/**
 * Write the token cookie on the client. Without `remember` it is a session
 * cookie, cleared when the browser closes; with it, it lasts 30 days.
 * Pass null to remove it.
 */
function writeTokenCookie(value: string | null, remember = false) {
  if (!import.meta.client) return
  const parts = [`${TOKEN_COOKIE}=${value ? encodeURIComponent(value) : ''}`, 'path=/', 'samesite=lax']
  if (value === null) parts.push('max-age=0')
  else if (remember) parts.push(`max-age=${REMEMBER_ME_MAX_AGE}`)
  if (location.protocol === 'https:') parts.push('secure')
  document.cookie = parts.join('; ')
}

/**
 * useAuth – manages authentication state against the Laravel Sanctum API.
 * The token lives in a cookie readable by JavaScript ('sanctum_token'); how long
 * it lasts depends on "Remember me" at login.
 * User state is stored in Nuxt's useState for SSR-safe reactivity.
 */
export function useAuth() {
  const config = useRuntimeConfig()
  // watch: false – the cookie is written by writeTokenCookie so each login can
  // choose its own lifetime. On the server, setting it to null still clears it.
  const token = useCookie<string | null>(TOKEN_COOKIE, { watch: false })
  const user = useState('auth.user', () => null)

  function setToken(value: string | null, remember = false) {
    token.value = value
    writeTokenCookie(value, remember)
  }

  // Base fetch helper (no auth header — used for login/register)
  async function apiFetch(path, options = {}) {
    return $fetch(path, {
      baseURL: config.public.apiBase,
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      ...options,
    })
  }

  // Authenticated fetch helper
  async function authFetch(path, options = {}) {
    return $fetch(path, {
      baseURL: config.public.apiBase,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        Authorization: `Bearer ${token.value}`,
      },
      ...options,
    })
  }

  async function register(name, email, password) {
    const data = await apiFetch('/auth/register', {
      method: 'POST',
      body: { name, email, password, password_confirmation: password },
    })
    setToken(data.token, true) // new sign-ups stay logged in
    user.value = data.user
    return data
  }

  async function login(email, password, remember = false) {
    const data = await apiFetch('/auth/login', {
      method: 'POST',
      body: { email, password },
    })
    setToken(data.token, remember)
    user.value = data.user
    return data
  }

  // Someone an admin invited: their account is there, waiting for a name and password
  async function acceptInvitation({ token: invitation, email, name, password }: Record<'token' | 'email' | 'name' | 'password', string>) {
    const data = await apiFetch('/auth/accept-invitation', {
      method: 'POST',
      body: { token: invitation, email, name, password, password_confirmation: password },
    })
    setToken(data.token, true)
    user.value = data.user
    return data
  }

  // Drop the token and user here, without telling the API
  function forget() {
    setToken(null)
    user.value = null
    useMyTaskCounts().counts.value = null
  }

  async function logout() {
    try {
      if (token.value) {
        await authFetch('/auth/logout', { method: 'POST' })
      }
    } finally {
      forget()
    }
  }

  async function fetchUser() {
    if (!token.value) return
    try {
      const data = await authFetch('/auth/me')
      user.value = data
    } catch {
      setToken(null)
      user.value = null
    }
  }

  const isAuthenticated = computed(() => !!token.value && !!user.value)

  return { user, token, isAuthenticated, login, logout, forget, register, acceptInvitation, fetchUser }
}
