/** Month helpers for the task calendar. Months are "YYYY-MM", days "YYYY-MM-DD", in local time. */

const pad = (n: number) => String(n).padStart(2, '0')
const toDay = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
const parseDay = (value: string) => {
  const [y, m, d] = value.split('-').map(Number)
  return new Date(y, m - 1, d)
}

export const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']

/** A day some days later (or earlier) */
export function shiftDay(day: string, by: number) {
  const d = parseDay(day)
  d.setDate(d.getDate() + by)
  return toDay(d)
}

/** How many days from one day to another, negative when it's earlier */
export function daysBetween(from: string, to: string) {
  return Math.round((parseDay(to).getTime() - parseDay(from).getTime()) / 86_400_000)
}

/** 0 for Sunday to 6 for Saturday, as in WEEKDAYS */
export function weekday(day: string) {
  return parseDay(day).getDay()
}

/** This month, or the given one when it's a real "YYYY-MM" */
export function calendarMonth(value?: unknown) {
  if (typeof value === 'string' && /^\d{4}-(0[1-9]|1[0-2])$/.test(value)) return value
  return localDate().slice(0, 7)
}

export function shiftMonth(month: string, by: number) {
  const [y, m] = month.split('-').map(Number)
  const d = new Date(y, m - 1 + by, 1)
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}`
}

/** "2026-12" → "December 2026" */
export function monthLabel(month: string) {
  return parseDay(`${month}-01`).toLocaleDateString('en-US', { month: 'long', year: 'numeric' })
}

/** The days a month grid shows: whole weeks, Sunday to Saturday, around the month */
export function calendarDays(month: string) {
  const first = parseDay(`${month}-01`)
  const start = new Date(first)
  start.setDate(1 - first.getDay())
  const last = new Date(first.getFullYear(), first.getMonth() + 1, 0)
  const end = new Date(last)
  end.setDate(last.getDate() + (6 - last.getDay()))
  const days = []
  for (const d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) days.push(toDay(d))
  return days
}

/** "2026-12-21" → "Monday, December 21" (or a shorter form) */
export function dayLabel(day: string, style: 'long' | 'short' = 'long') {
  return parseDay(day).toLocaleDateString('en-US', style === 'long'
    ? { weekday: 'long', month: 'long', day: 'numeric' }
    : { weekday: 'short', month: 'short', day: 'numeric' })
}
