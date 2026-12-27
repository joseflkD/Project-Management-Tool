/** Route middleware, after 'auth': pages only admins can see. */
export default defineNuxtRouteMiddleware(() => {
  const { user } = useAuth()
  if (user.value?.role !== 'Admin') return navigateTo('/dashboard')
})
