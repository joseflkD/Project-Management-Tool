/**
 * Turns activity log entries (GET /dashboard/activity, /projects/{id}/activity)
 * into sentences such as "moved TL-12 Write the docs to Done".
 */

export interface ActivityEntry {
  id: number
  type: string
  created_at: string
  user: { id: number, name: string } | null
  project: { id: number, name: string, key: string }
  task: { id: number | null, code: string, title: string } | null
  details: Record<string, any>
}

/** A piece of the sentence: plain text, a task, or a project. */
export type ActivityPart =
  | { text: string, strong?: boolean }
  | { task: NonNullable<ActivityEntry['task']>, projectId: number }
  | { project: ActivityEntry['project'] }

const FIELD_NAMES: Record<string, string> = {
  title: 'title',
  description: 'description',
  type: 'type',
  priority: 'priority',
  due_date: 'due date',
  story_points: 'story points',
  labels: 'labels',
  name: 'name',
  key: 'key',
  status: 'status',
  start_date: 'start date',
}

/** ["a", "b", "c"] → "a, b and c" */
function list(items: string[]) {
  return items.length < 2 ? (items[0] ?? '') : `${items.slice(0, -1).join(', ')} and ${items.at(-1)}`
}

function fields(names: string[] = []) {
  return list(names.map(n => FIELD_NAMES[n] ?? n.replaceAll('_', ' ')))
}

const ICONS: Record<string, string> = {
  'project.created': 'create_new_folder',
  'project.updated': 'edit_note',
  'task.created': 'add_task',
  'task.status_changed': 'arrow_forward',
  'task.assigned': 'person',
  'task.updated': 'edit',
  'task.deleted': 'delete',
  'task.commented': 'chat_bubble',
  'task.checklist_completed': 'checklist',
  'task.attachment_added': 'attach_file',
  'task.attachment_removed': 'scan_delete',
  'member.added': 'person_add',
  'member.removed': 'person_remove',
  'member.role_changed': 'badge',
  'member.joined': 'waving_hand',
  'member.left': 'logout',
}

export function activityIcon(entry: ActivityEntry) {
  if (entry.type === 'task.status_changed' && entry.details.to === 'done') return 'check_circle'
  return ICONS[entry.type] ?? 'history'
}

/**
 * The sentence after the person's name. With inProject, the project is
 * the page being looked at, so it's "the project" rather than its name.
 */
export function describeActivity(entry: ActivityEntry, inProject = false): ActivityPart[] {
  const d = entry.details ?? {}
  const project: ActivityPart = inProject ? { text: 'the project' } : { project: entry.project }
  const task: ActivityPart = entry.task ? { task: entry.task, projectId: entry.project.id } : { text: 'a task' }
  // On the dashboard, say which project a task is in
  const inWhere: ActivityPart[] = inProject ? [] : [{ text: ' in ' }, project]
  const t = (text: string, strong = false): ActivityPart => ({ text, strong })

  switch (entry.type) {
    case 'project.created':
      return [t('created '), project]
    case 'project.updated':
      if (d.status && d.fields?.length === 1) return [t('marked '), project, t(' as '), t(d.status.to_label ?? d.status.to, true)]
      return [t(`changed the ${fields(d.fields)} of `), project, ...(d.status ? [t(', now '), t(d.status.to_label ?? d.status.to, true)] : [])]
    case 'task.created':
      return [t('created '), task, ...inWhere]
    case 'task.status_changed':
      return [t('moved '), task, t(' to '), t(d.to_label ?? d.to, true), ...inWhere]
    case 'task.assigned':
      if (!d.assignee) return [t('unassigned '), task, ...inWhere]
      if (d.assignee.id === entry.user?.id) return [t('took '), task, ...inWhere]
      return [t('assigned '), task, t(' to '), t(d.assignee.name, true), ...inWhere]
    case 'task.updated':
      return [t(`changed the ${fields(d.fields)} of `), task, ...inWhere]
    case 'task.checklist_completed':
      return [t('completed the checklist on '), task, ...inWhere]
    case 'task.commented':
      return [t('commented on '), task, ...inWhere]
    case 'task.attachment_added':
      return [t('attached '), t(d.file ?? 'a file', true), t(' to '), task, ...inWhere]
    case 'task.attachment_removed':
      return [t('removed '), t(d.file ?? 'a file', true), t(' from '), task, ...inWhere]
    case 'task.deleted':
      return [t('deleted '), { text: entry.task ? `${entry.task.code} ${entry.task.title}` : 'a task', strong: true }, ...inWhere]
    case 'member.added':
      return [t('added '), t(d.member?.name ?? 'someone', true), t(' to '), project]
    case 'member.removed':
      return [t('removed '), t(d.member?.name ?? 'someone', true), t(' from '), project]
    case 'member.role_changed':
      return [t('made '), t(d.member?.name ?? 'someone', true), t(` a ${d.role} on `), project]
    case 'member.joined':
      return [t('joined '), project]
    case 'member.left':
      return [t('left '), project]
    default:
      return [t('made a change in '), project]
  }
}

/** "just now", "5m ago", "3h ago", "Yesterday", "Mar 4", "Mar 4, 2025" */
export function timeAgo(iso: string, now = Date.now()) {
  const date = new Date(iso)
  const seconds = Math.max(0, (now - date.getTime()) / 1000)
  if (seconds < 60) return 'just now'
  if (seconds < 3600) return `${Math.floor(seconds / 60)}m ago`

  const today = new Date(now)
  const sameDay = (a: Date, b: Date) => a.toDateString() === b.toDateString()
  if (sameDay(date, today)) return `${Math.floor(seconds / 3600)}h ago`

  const yesterday = new Date(now)
  yesterday.setDate(yesterday.getDate() - 1)
  if (sameDay(date, yesterday)) return 'Yesterday'

  return date.toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
    ...(date.getFullYear() !== today.getFullYear() ? { year: 'numeric' } : {}),
  })
}

/** Full date and time, for the tooltip on a relative time */
export function fullTime(iso: string) {
  return new Date(iso).toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' })
}
