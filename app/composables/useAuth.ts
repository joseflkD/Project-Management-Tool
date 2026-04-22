/**
 * useAuth – manages authentication state against the Laravel Sanctum API.
 * Token is stored in an HTTP cookie ('sanctum_token').
 * User state is stored in Nuxt's useState for SSR-safe reactivity.
 */
export function useAuth() {
  const config = useRuntimeConfig()
  const token = useCookie('sanctum_token', { maxAge: 60 * 60 * 24 * 7 }) // 7 days
  const user = useState('auth.user', () => null)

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
    token.value = data.token
    user.value = data.user
    return data
  }

  async function login(email, password) {
    const data = await apiFetch('/auth/login', {
      method: 'POST',
      body: { email, password },
    })
    token.value = data.token
    user.value = data.user
    return data
  }

  async function logout() {
    try {
      if (token.value) {
        await authFetch('/auth/logout', { method: 'POST' })
      }
    } finally {
      token.value = null
      user.value = null
    }
  }

  async function fetchUser() {
    if (!token.value) return
    try {
      const data = await authFetch('/auth/me')
      user.value = data
    } catch {
      token.value = null
      user.value = null
    }
  }

  const isAuthenticated = computed(() => !!token.value && !!user.value)

  return { user, token, isAuthenticated, login, logout, register, fetchUser }
}
