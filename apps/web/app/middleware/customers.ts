/** Route middleware, after 'auth': the Customers pages, for whoever an admin gave access. */
export default defineNuxtRouteMiddleware(() => {
  const { user } = useAuth()
  if (!canSeeCustomers(user.value)) return navigateTo('/dashboard')
})
