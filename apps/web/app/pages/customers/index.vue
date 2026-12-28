<!-- Every customer the company has acquired, to search and open. -->
<script setup>
definePageMeta({ middleware: ['auth', 'customers'] })
useHead({ title: 'Customers – Tasklane' })

const { user } = useAuth()
const canEdit = computed(() => canEditCustomers(user.value))
const today = useToday()
const { data, pending, error, refresh } = useFetch('/customers', {
  baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders(), server: false,
})
const customers = computed(() => data.value ?? [])

const search = ref('')
const bcs = ref('')
const summary = computed(() => {
  if (!data.value) return ''
  const n = s => customers.value.filter(c => bcsState(c, today.value) === s).length
  return [
    `${customers.value.length} ${customers.value.length === 1 ? 'customer' : 'customers'}`,
    n('expired') && `${n('expired')} with an expired BCS`,
    n('soon') && `${n('soon')} expiring within ${BCS_SOON_DAYS} days`,
  ].filter(Boolean).join(', ')
})
const visible = computed(() => {
  const q = search.value.trim().toLowerCase()
  return customers.value.filter(c => (!bcs.value || bcsState(c, today.value) === bcs.value)
    && (!q || CUSTOMER_FIELDS.some(f => f.type !== 'date' && c[f.key]?.toLowerCase().includes(q))))
})
function clearFilters() {
  search.value = bcs.value = ''
}

const adding = ref(false)
const onAdded = customer => navigateTo(`/customers/${customer.id}`)
</script>

<template>
  <div class="page">
    <div class="max-w-[1080px]">
      <div class="flex flex-wrap items-end justify-between gap-x-8 gap-y-4">
        <div>
          <h1 class="page-title">Customers</h1>
          <p class="mt-1 min-h-6 text-base text-muted">{{ summary }}</p>
        </div>
        <button v-if="canEdit" type="button" class="btn-primary" @click="adding = true">Add customer</button>
      </div>

      <div v-if="customers.length" class="mt-5 flex flex-wrap items-center gap-2">
        <label class="w-full sm:w-80">
          <span class="sr-only">Search customers</span>
          <input v-model="search" type="search" class="field-input min-h-11 !py-2" placeholder="Search by name, product, TIN or contact" />
        </label>
        <select v-model="bcs" aria-label="BCS expiry" class="field-input filter">
          <option value="">Any BCS expiry</option>
          <option value="soon">Expiring within {{ BCS_SOON_DAYS }} days</option>
          <option value="expired">Expired</option>
          <option value="none">No date yet</option>
        </select>
      </div>

      <div v-if="error && !data" class="card mt-5">
        <p class="section-title">Couldn't load the customers.</p>
        <button type="button" class="btn-secondary mt-4" @click="refresh()">Try again</button>
      </div>
      <div v-else-if="!data" class="card mt-5 space-y-3" :aria-busy="pending">
        <div v-for="n in 4" :key="n" class="h-12 animate-pulse rounded-[10px] bg-surface-2"></div>
      </div>
      <div v-else-if="!customers.length" class="card mt-5">
        <p class="section-title">No customers yet</p>
        <p class="mt-1.5 text-base text-muted">{{ canEdit ? 'Add the first one with their client name. You can fill in the rest later.' : "They'll show here once someone adds them." }}</p>
      </div>
      <p v-else-if="!visible.length" class="mt-7 text-base text-muted">No customers match. <button type="button" class="link-button" @click="clearFilters">Clear filters</button></p>

      <div v-else class="card mt-5 !py-2">
        <div class="hidden gap-4 border-b border-border pb-2 pt-1.5 text-sm text-muted lg:grid lg:grid-cols-[2.2fr_1.3fr_1.7fr_1.1fr_1.4fr]" aria-hidden="true">
          <span>Client</span><span>Project/Product</span><span>Contact</span><span>Acquired</span><span>BCS expiry</span>
        </div>
        <ul class="divide-y divide-border">
          <li v-for="c in visible" :key="c.id">
            <NuxtLink
              :to="`/customers/${c.id}`"
              class="relative -mx-2 grid min-h-[68px] items-center gap-x-4 gap-y-0.5 rounded-[10px] px-2 py-3 text-sm text-fg hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-fg lg:grid-cols-[2.2fr_1.3fr_1.7fr_1.1fr_1.4fr]"
            >
              <span class="min-w-0">
                <span class="block truncate text-base font-semibold">{{ c.client_name }}</span>
                <span v-if="c.company_name" class="block truncate text-muted">{{ c.company_name }}</span>
              </span>
              <span :class="['truncate', !c.product && 'max-lg:hidden']"><span class="sr-only">Project/Product: </span>{{ c.product ?? '–' }}</span>
              <span :class="['min-w-0', !(c.contact_person || c.contact_number || c.contact_email) && 'max-lg:hidden']">
                <span class="sr-only">Contact: </span>
                <span class="block truncate">{{ c.contact_person ?? c.contact_number ?? c.contact_email ?? '–' }}</span>
                <span v-if="c.contact_person && (c.contact_number || c.contact_email)" class="block truncate text-muted">{{ c.contact_number ?? c.contact_email }}</span>
              </span>
              <span :class="!c.acquired_on && 'max-lg:hidden'"><span class="text-muted lg:sr-only">Acquired: </span>{{ formatDate(c.acquired_on) ?? '–' }}</span>
              <span :class="[!c.bcs_expires_on && 'max-lg:hidden', { expired: 'font-semibold text-danger', soon: 'font-semibold' }[bcsState(c, today)]]"><span class="font-normal text-muted lg:sr-only">BCS: </span>{{ bcsText(c, today) ?? '–' }}</span>
            </NuxtLink>
          </li>
        </ul>
      </div>
    </div>
    <CustomerFormModal :open="adding" :customers="customers" @close="adding = false" @saved="onAdded" />
  </div>
</template>
