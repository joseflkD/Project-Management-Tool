/**
 * useApi – returns headers needed for authenticated requests to the Laravel API.
 * Reads the token from a cookie named 'sanctum_token'.
 */
export function useApiHeaders() {
  const token = useCookie('sanctum_token')
  return computed(() => ({
    Accept: 'application/json',
    'Content-Type': 'application/json',
    ...(token.value ? { Authorization: `Bearer ${token.value}` } : {}),
  }))
}

/**
 * $api – a thin wrapper around $fetch that always points to the Laravel API base
 * and injects the Sanctum bearer token automatically.
 */
export function useApi() {
  const config = useRuntimeConfig()
  const token = useCookie('sanctum_token')

  async function request(path, options = {}) {
    return $fetch(path, {
      baseURL: config.public.apiBase,
      headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        ...(token.value ? { Authorization: `Bearer ${token.value}` } : {}),
      },
      ...options,
    })
  }

  return { request }
}
