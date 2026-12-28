<!-- One customer: their details and files. -->
<script setup>
definePageMeta({ middleware: ['auth', 'customers'] })

const route = useRoute()
const { request } = useApi()
const { user } = useAuth()
const canEdit = computed(() => canEditCustomers(user.value))
const today = useToday()
const { data: customer, error, refresh } = useFetch(() => `/customers/${route.params.id}`, {
  baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders(), server: false,
})
useHead({ title: () => `${customer.value?.client_name ?? 'Customer'} – Tasklane` })

const missing = computed(() => CUSTOMER_FIELDS.filter(f => !customer.value?.[f.key]).length)

const editing = ref(false)
const others = ref([]) // for suggestions
async function edit() {
  others.value = await request('/customers').catch(() => [])
  editing.value = true
}
function onSaved(saved) {
  customer.value = saved
  editing.value = false
}

const deleting = ref(false)
const busy = ref(false)
const deleteError = ref('')
async function remove() {
  busy.value = true
  deleteError.value = ''
  try {
    await request(`/customers/${customer.value.id}`, { method: 'DELETE' })
    await navigateTo('/customers')
  } catch {
    deleteError.value = "Couldn't delete the customer. Please try again."
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="page">
    <div class="max-w-[820px]">
      <NuxtLink to="/customers" class="link-button -ml-2 inline-flex items-center">All customers</NuxtLink>

      <div v-if="error" class="card mt-3">
        <p class="section-title">{{ error.statusCode === 404 ? "This customer doesn't exist any more." : "Couldn't load this customer." }}</p>
        <button v-if="error.statusCode !== 404" type="button" class="btn-secondary mt-4" @click="refresh()">Try again</button>
      </div>
      <div v-else-if="!customer" class="card mt-3 space-y-3" aria-busy="true">
        <div v-for="n in 5" :key="n" class="h-10 animate-pulse rounded-[10px] bg-surface-2"></div>
      </div>

      <template v-else>
        <div class="mt-1 flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
          <div class="min-w-0">
            <h1 class="page-title [overflow-wrap:anywhere]">{{ customer.client_name }}</h1>
            <p v-if="customer.company_name" class="mt-1 text-base text-muted [overflow-wrap:anywhere]">{{ customer.company_name }}</p>
          </div>
          <button v-if="canEdit" type="button" class="btn-primary" @click="edit">Edit details</button>
        </div>

        <section class="card mt-5" aria-labelledby="details-heading">
          <div class="flex flex-wrap items-baseline justify-between gap-x-4">
            <h2 id="details-heading" class="section-title">Details</h2>
            <p v-if="missing" class="text-sm text-muted">{{ missing }} still to fill in</p>
          </div>
          <dl class="mt-3 divide-y divide-border">
            <div v-for="f in CUSTOMER_FIELDS" :key="f.key" class="grid gap-x-4 gap-y-0.5 py-2.5 sm:grid-cols-[180px_1fr]">
              <dt class="text-sm text-muted">{{ f.label }}</dt>
              <dd class="min-w-0 whitespace-pre-line text-base text-fg [overflow-wrap:anywhere]">
                <span v-if="!customer[f.key]" class="text-muted">Not added yet</span>
                <a v-else-if="f.type === 'email'" :href="`mailto:${customer[f.key]}`" class="underline decoration-1 underline-offset-4 hover:decoration-2">{{ customer[f.key] }}</a>
                <a v-else-if="f.type === 'tel'" :href="`tel:${customer[f.key].replace(/[^\d+]/g, '')}`" class="underline decoration-1 underline-offset-4 hover:decoration-2">{{ customer[f.key] }}</a>
                <template v-else-if="f.type === 'date'">{{ formatDate(customer[f.key]) }}<span v-if="f.key === 'bcs_expires_on' && ['soon', 'expired'].includes(bcsState(customer, today))" :class="['ml-2 text-sm font-semibold', bcsState(customer, today) === 'expired' && 'text-danger']">{{ bcsState(customer, today) === 'expired' ? 'Expired' : bcsText(customer, today) }}</span></template>
                <template v-else>{{ customer[f.key] }}</template>
              </dd>
            </div>
          </dl>
        </section>

        <section class="card mt-5">
          <FileList :key="customer.id" :owner-id="customer.id" kind="customer" title="File attachments" :files="customer.files" :readonly="!canEdit" />
          <p v-if="!canEdit && !customer.files.length" class="mt-1.5 text-sm text-muted">No files yet.</p>
        </section>

        <p class="mt-5 text-sm text-muted">Added {{ customer.created_by ? `by ${customer.created_by} ` : '' }}on {{ shortDate(customer.created_at) }}</p>
        <template v-if="user?.role === 'Admin'">
          <button v-if="!deleting" type="button" class="link-button -ml-2 !text-danger" @click="deleting = true">Delete customer</button>
          <div v-else class="mt-3 rounded-[10px] bg-bg px-4 py-3" role="group" aria-label="Are you sure?" @keydown.esc="deleting = false">
            <p class="text-sm text-fg">Delete {{ customer.client_name }}, with all their details and files? This can't be undone.</p>
            <p v-if="deleteError" role="alert" class="mt-1 text-sm text-danger">{{ deleteError }}</p>
            <div class="mt-2.5 flex flex-wrap gap-2">
              <button type="button" class="btn-secondary !text-danger" :disabled="busy" @click="remove">{{ busy ? 'Deleting…' : 'Delete customer' }}</button>
              <button type="button" class="btn-secondary" :disabled="busy" @click="deleting = false">Keep</button>
            </div>
          </div>
        </template>
        <CustomerFormModal :open="editing" :customer="customer" :customers="others" @close="editing = false" @saved="onSaved" />
      </template>
    </div>
  </div>
</template>
