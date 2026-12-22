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

/** Today's local date as "YYYY-MM-DD", optionally shifted by some days */
export function localDate(offsetDays = 0) {
  const d = new Date()
  d.setDate(d.getDate() + offsetDays)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

/** "2027-03-01" → "Mar 1", adding the year only when it isn't this year */
export function shortDate(value?: string | null) {
  if (!value) return null
  const [y, m, d] = value.slice(0, 10).split('-').map(Number)
  const date = new Date(y, m - 1, d)
  return date.toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    ...(y !== new Date().getFullYear() ? { year: 'numeric' } : {}),
  })
}

/** Where an open task's due date falls, for grouping My Tasks */
export const DUE_GROUPS = [
  { key: 'overdue', label: 'Late',        tone: 'danger' },
  { key: 'today',   label: 'Today',       tone: 'warning' },
  { key: 'week',    label: 'Next 7 days', tone: 'accent' },
  { key: 'later',   label: 'Later',       tone: 'muted' },
  { key: 'none',    label: 'No date', tone: 'muted' },
] as const

/** In a page, pass useToday()'s date. */
export function dueGroup(dueOn?: string | null, today = localDate()) {
  if (!dueOn) return 'none'
  if (dueOn < today) return 'overdue'
  if (dueOn === today) return 'today'
  if (dueOn <= shiftDay(today, 7)) return 'week'
  return 'later'
}

/**
 * Where to go after logging in or signing up: a ?redirect= path on this
 * site, never another site ("//evil.com" or "https://…"), else the dashboard.
 */
export function safeRedirect(value: unknown) {
  return typeof value === 'string' && value.startsWith('/') && !value.startsWith('//') && !value.startsWith('/\\')
    ? value
    : '/dashboard'
}

/** Past its due date and not done. In a page, pass useToday()'s date. */
export function isTaskLate(task: { status: string, due_on?: string | null }, today = localDate()) {
  return task.status !== 'done' && !!task.due_on && task.due_on < today
}

/** When a task is due, to follow a name: "late, was Dec 18", "due today", "no date" */
export function duePhrase(task: { status: string, due_on?: string | null, completed_at?: string | null }, today = localDate()) {
  if (task.status === 'done') return task.completed_at ? `finished ${shortDate(task.completed_at)}` : 'finished'
  if (!task.due_on) return 'no date'
  if (isTaskLate(task, today)) return `late, was ${shortDate(task.due_on)}`
  if (task.due_on === today) return 'due today'
  if (task.due_on === shiftDay(today, 1)) return 'due tomorrow'
  return `due ${shortDate(task.due_on)}`
}

/** Who has a task: "You", their name or "Nobody yet" */
export function assigneeLabel(task: { assignee?: { id: number, name: string } | null }, myId?: number) {
  return !task.assignee ? 'Nobody yet' : task.assignee.id === myId ? 'You' : task.assignee.name
}

/** When a task is due, in a column of its own: "4 days late", "Today", "Thu, Dec 24" */
export function dueLabel(task: { status: string, due_on?: string | null, completed_at?: string | null }, today = localDate()) {
  if (task.status === 'done') return task.completed_at ? `Done ${shortDate(task.completed_at)}` : 'Done'
  if (!task.due_on) return 'No date'
  const days = daysBetween(today, task.due_on)
  if (days < 0) return days === -1 ? '1 day late' : `${-days} days late`
  if (days === 0) return 'Today'
  if (days === 1) return 'Tomorrow'
  return days < 14 ? dayLabel(task.due_on, 'short') : shortDate(task.due_on)
}

const PRIORITY_ORDER = ['urgent', 'high', 'medium', 'low']

/** Soonest due first, undated last; the more urgent first on the same day */
export function byDue(a: any, b: any) {
  return (a.due_on ?? '9999').localeCompare(b.due_on ?? '9999') || byPriority(a, b)
}
export function byPriority(a: any, b: any) {
  return PRIORITY_ORDER.indexOf(a.priority) - PRIORITY_ORDER.indexOf(b.priority)
}
