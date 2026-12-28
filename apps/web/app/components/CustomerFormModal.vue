<!--
  Add a customer, with files, or edit one's details. Only the client's name
  is needed. Files upload once a new customer is saved; if some don't, the
  dialog stays open to retry them. `customers` gives suggestions.
  Emits `saved` with the customer.
-->
<script setup>
const props = defineProps({
  open:      { type: Boolean, default: false },
  customer:  { type: Object, default: null }, // to edit
  customers: { type: Array, default: () => [] },
})
const emit = defineEmits(['close', 'saved'])

const { request } = useApi()
const form = reactive({})
const errors = ref({})
const failure = ref('')
const saving = ref(false)
const asking = ref(false) // about closing with something typed
const created = ref(null) // a new one that's saved, though its files may not be
const files = ref(null)
let before = ''

watch(() => props.open, (open) => {
  if (!open) return
  for (const f of CUSTOMER_FIELDS) form[f.key] = props.customer?.[f.key] ?? ''
  before = JSON.stringify(form)
  errors.value = {}
  failure.value = ''
  asking.value = false
  created.value = null
}, { immediate: true })

const suggestions = key => [...new Set(props.customers.map(c => c[key]).filter(Boolean))].sort((a, b) => a.localeCompare(b))

async function save() {
  if (saving.value) return
  errors.value = {}
  failure.value = ''
  if (!form.client_name.trim()) {
    errors.value = { client_name: "Enter the client's name." }
    document.getElementById('customer-client_name')?.focus()
    return
  }
  saving.value = true
  try {
    const id = props.customer?.id ?? created.value?.id
    const saved = await request(id ? `/customers/${id}` : '/customers', { method: id ? 'PATCH' : 'POST', body: { ...form } })
    before = JSON.stringify(form)
    if (!props.customer) created.value = saved
    const missed = await files.value?.uploadQueued(saved.id) ?? 0
    if (missed) failure.value = `The customer is saved, but ${missed === 1 ? "a file wasn't" : `${missed} files weren't`} uploaded. Retry or remove ${missed === 1 ? 'it' : 'them'}, then choose Done.`
    else emit('saved', saved)
  } catch (e) {
    errors.value = validationErrors(e)
    const first = CUSTOMER_FIELDS.find(f => errors.value[f.key])
    if (first) nextTick(() => document.getElementById(`customer-${first.key}`)?.focus())
    else failure.value = e?.statusCode === 403 ? "You can't change customers any more." : "Couldn't save the customer. Please try again."
  } finally {
    saving.value = false
  }
}

function close() {
  if (saving.value) return
  if (created.value) return emit('saved', created.value)
  if (JSON.stringify(form) === before && !files.value?.hasQueued) return emit('close')
  asking.value = true
  nextTick(() => document.getElementById('customer-keep')?.focus())
}
</script>

<template>
  <AppModal :open="open" :title="customer ? 'Edit customer' : 'Add a customer'" wide :persistent="saving" @close="close">
    <form class="flex flex-col gap-5" novalidate @submit.prevent="save">
      <div class="grid gap-x-4 gap-y-4 sm:grid-cols-2">
        <div v-for="f in CUSTOMER_FIELDS" :key="f.key" :class="f.wide && 'sm:col-span-2'">
          <label :for="`customer-${f.key}`" class="field-label mb-1.5 block">{{ f.label }}<span v-if="f.required" class="font-normal text-muted"> (required)</span></label>
          <textarea
            v-if="f.key === 'address'" :id="`customer-${f.key}`" v-model="form[f.key]" rows="2" :maxlength="f.max" class="field-input resize-y"
            :aria-invalid="!!errors[f.key]" :aria-describedby="`customer-${f.key}-note`"
          ></textarea>
          <input
            v-else :id="`customer-${f.key}`" v-model="form[f.key]" :type="f.type ?? 'text'" :maxlength="f.max" class="field-input min-h-11" autocomplete="off"
            :list="f.suggest ? `customer-${f.key}-list` : undefined" :required="f.required" :aria-invalid="!!errors[f.key]" :aria-describedby="errors[f.key] || f.help ? `customer-${f.key}-note` : undefined"
          />
          <datalist v-if="f.suggest" :id="`customer-${f.key}-list`"><option v-for="s in suggestions(f.key)" :key="s" :value="s" /></datalist>
          <p v-if="errors[f.key]" :id="`customer-${f.key}-note`" class="mt-1 text-sm text-danger">{{ errors[f.key] }}</p>
          <p v-else-if="f.help" :id="`customer-${f.key}-note`" class="mt-1 text-xs text-muted">{{ f.help }}</p>
        </div>
      </div>

      <FileList v-if="open && !customer" ref="files" :owner-id="created?.id ?? null" kind="customer" :disabled="saving" />

      <p v-if="failure" role="alert" class="text-sm text-danger">{{ failure }}</p>
      <div v-if="asking" class="rounded-[10px] bg-surface-2 px-4 py-3" role="group" aria-label="Are you sure?">
        <p class="text-sm text-fg">Close without saving what you've entered?</p>
        <div class="mt-2.5 flex flex-wrap gap-2">
          <button id="customer-keep" type="button" class="btn-primary" @click="asking = false">Keep editing</button>
          <button type="button" class="btn-secondary !text-danger" @click="emit('close')">Discard</button>
        </div>
      </div>
      <div v-else class="flex flex-wrap justify-end gap-2">
        <button v-if="!created" type="button" class="btn-secondary" :disabled="saving" @click="close">Cancel</button>
        <button type="submit" class="btn-primary" :disabled="saving">{{ saving ? 'Saving…' : created ? 'Done' : customer ? 'Save changes' : 'Add customer' }}</button>
      </div>
    </form>
  </AppModal>
</template>
