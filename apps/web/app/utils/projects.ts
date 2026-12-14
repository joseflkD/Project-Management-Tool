// Shared labels, colours and formatting for projects and tasks.

export const PROJECT_STATUSES = [
  { value: 'active',    label: 'Active',    tone: 'success' },
  { value: 'on_hold',   label: 'On hold',   tone: 'warning' },
  { value: 'completed', label: 'Completed', tone: 'accent' },
  { value: 'archived',  label: 'Archived',  tone: 'muted' },
] as const

export const TASK_COLUMNS = [
  { value: 'todo',        label: 'To do',       tone: 'muted' },
  { value: 'in_progress', label: 'In progress', tone: 'accent' },
  { value: 'review',      label: 'Review',      tone: 'warning' },
  { value: 'done',        label: 'Done',        tone: 'success' },
] as const

// Written out in full so Tailwind keeps the classes
export const TONE_CLASSES = {
  accent:  { text: 'text-accent-fg', soft: 'bg-accent/10 text-accent-fg border-accent/20',   dot: 'bg-accent',  bar: 'bg-accent' },
  success: { text: 'text-success',   soft: 'bg-success/10 text-success border-success/20',   dot: 'bg-success', bar: 'bg-success' },
  warning: { text: 'text-warning',   soft: 'bg-warning/10 text-warning border-warning/20',   dot: 'bg-warning', bar: 'bg-warning' },
  danger:  { text: 'text-danger',    soft: 'bg-danger/10 text-danger border-danger/20',      dot: 'bg-danger',  bar: 'bg-danger' },
  muted:   { text: 'text-muted',     soft: 'bg-surface-2 text-muted border-border',          dot: 'bg-muted',   bar: 'bg-muted' },
} as const

export const PRIORITY_TONES = { low: 'muted', medium: 'accent', high: 'warning', urgent: 'danger' } as const

export function projectStatus(value: string) {
  return PROJECT_STATUSES.find(s => s.value === value) ?? PROJECT_STATUSES[0]
}

/** "2027-03-01" → "Mar 1, 2027" (read as a calendar date, not shifted by time zone) */
export function formatDate(value?: string | null) {
  if (!value) return null
  const [y, m, d] = value.split('-').map(Number)
  return new Date(y, m - 1, d).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

/** Due date has passed and the project isn't finished */
export function isOverdue(project: { due_date?: string | null, status: string }) {
  if (!project.due_date || ['completed', 'archived'].includes(project.status)) return false
  const today = new Date()
  const todayStr = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`
  return project.due_date < todayStr
}

export function initials(name?: string | null) {
  return (name ?? '?').split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]?.toUpperCase()).join('') || '?'
}

/** Field errors from a Laravel 422 response, as { field: 'first message' } */
export function validationErrors(error: any): Record<string, string> {
  const errors = error?.data?.errors ?? {}
  return Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, Array.isArray(v) ? String(v[0]) : String(v)]))
}
