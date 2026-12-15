/**
 * Route middleware: redirects unauthenticated users to /login.
 * Applied to any page that uses definePageMeta({ middleware: 'auth' }).
 */
export default defineNuxtRouteMiddleware(async (to) => {
  const { isAuthenticated, fetchUser } = useAuth()

  // Attempt to restore user from stored token on first load
  if (!isAuthenticated.value) {
    await fetchUser()
  }

  if (!isAuthenticated.value) {
    return navigateTo({ path: '/login', query: to.fullPath !== '/dashboard' ? { redirect: to.fullPath } : {} })
  }
})
