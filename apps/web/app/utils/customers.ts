// Customers: who may see them, their details, and when their BCS runs out.

export const canSeeCustomers = (user: any) => ['view', 'edit'].includes(user?.customers)
export const canEditCustomers = (user: any) => user?.customers === 'edit'

/** A customer's details, in the order they're filled in and shown */
export const CUSTOMER_FIELDS = [
  { key: 'product',          label: 'Project/Product', max: 255, suggest: true },
  { key: 'client_name',      label: 'Client name', max: 255, required: true },
  { key: 'company_name',     label: 'Company name', max: 255 },
  { key: 'line_of_business', label: 'Line of business', max: 255, suggest: true },
  { key: 'address',          label: 'Address', max: 500, help: 'Company or client address', wide: true },
  { key: 'tin',              label: 'TIN #', max: 50 },
  { key: 'contact_person',   label: 'Contact person', max: 255 },
  { key: 'contact_number',   label: 'Contact #', max: 100, type: 'tel' },
  { key: 'contact_email',    label: 'Contact email', max: 255, type: 'email' },
  { key: 'acquired_on',      label: 'Date acquired', type: 'date' },
  { key: 'bcs_expires_on',   label: 'BCS expiry date', type: 'date' },
]

export const BCS_SOON_DAYS = 30

/** Whether a customer's BCS has expired, or will within 30 days */
export function bcsState(customer: { bcs_expires_on?: string | null }, today: string) {
  const day = customer.bcs_expires_on
  if (!day) return 'none'
  const left = daysBetween(today, day)
  return left < 0 ? 'expired' : left <= BCS_SOON_DAYS ? 'soon' : 'ok'
}

/** "Expired Nov 2, 2026", "Expires today", "Expires in 5 days", or just the date */
export function bcsText(customer: { bcs_expires_on?: string | null }, today: string) {
  const state = bcsState(customer, today)
  if (state === 'none') return null
  const date = formatDate(customer.bcs_expires_on)
  if (state === 'expired') return `Expired ${date}`
  if (state === 'ok') return date
  const left = daysBetween(today, customer.bcs_expires_on!)
  return left === 0 ? 'Expires today' : left === 1 ? 'Expires tomorrow' : `Expires in ${left} days`
}
