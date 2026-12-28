// Who can do what: admins and members, and each person's role on a project.

/** Lists say whether you may change a task; one that doesn't say is yours to change. */
export function canEditTask(task: { can?: { update?: boolean } }) {
  return task.can?.update !== false
}

/** You're more than a viewer on it */
export function canAddTasks(project: { can?: { contribute?: boolean } }) {
  return project.can?.contribute !== false
}

/** People who can be given a project's tasks: not viewers, nor anyone who can't log in */
export function canTakeTasks(member: { role?: string, active?: boolean }) {
  return member.role !== 'viewer' && member.active !== false
}

export const PROJECT_ROLES = [
  { value: 'member', label: 'Member' },
  { value: 'viewer', label: 'Viewer' },
] as const

export interface AccessChange {
  id: number
  type: string
  details: { role?: string, project?: string, access?: string }
  by: string | null
  created_at: string
}

/** A change to someone's access, to follow "by" whoever made it: "Made an admin" */
export function describeAccessChange({ type, details: d }: AccessChange) {
  switch (type) {
    case 'invited': return 'Invited'
    case 'invited_again': return 'Invited again'
    case 'joined': return 'Joined'
    case 'role_changed': return d.role === 'admin' ? 'Made an admin' : 'Made a member, no longer an admin'
    case 'customers_changed': return d.access === 'none' ? 'Access to customers removed' : `Allowed to ${d.access === 'edit' ? 'view and edit' : 'view'} customers`
    case 'deactivated': return 'Deactivated'
    case 'reactivated': return 'Reactivated'
    case 'password_reset_sent': return 'Sent a password reset'
    case 'project_added': return `Added to ${d.project} as a ${d.role}`
    case 'project_role_changed': return `Made a ${d.role} on ${d.project}`
    case 'project_removed': return `Removed from ${d.project}`
    default: return 'Access changed'
  }
}
