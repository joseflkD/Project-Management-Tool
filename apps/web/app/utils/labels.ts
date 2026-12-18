/**
 * Label colors. The API stores the name; these are the shades for light and
 * dark mode. Full class names on purpose, so Tailwind keeps them.
 */
export const LABEL_COLORS = [
  { value: 'gray',   label: 'Gray',   chip: 'bg-slate-500/15 text-slate-700 dark:text-slate-300',     dot: 'bg-slate-500' },
  { value: 'red',    label: 'Red',    chip: 'bg-red-500/15 text-red-700 dark:text-red-300',           dot: 'bg-red-500' },
  { value: 'orange', label: 'Orange', chip: 'bg-orange-500/15 text-orange-700 dark:text-orange-300',  dot: 'bg-orange-500' },
  { value: 'amber',  label: 'Yellow', chip: 'bg-amber-500/20 text-amber-800 dark:text-amber-300',     dot: 'bg-amber-400' },
  { value: 'green',  label: 'Green',  chip: 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300', dot: 'bg-emerald-500' },
  { value: 'teal',   label: 'Teal',   chip: 'bg-teal-500/15 text-teal-700 dark:text-teal-300',        dot: 'bg-teal-500' },
  { value: 'blue',   label: 'Blue',   chip: 'bg-blue-500/15 text-blue-700 dark:text-blue-300',        dot: 'bg-blue-500' },
  { value: 'violet', label: 'Violet', chip: 'bg-violet-500/15 text-violet-700 dark:text-violet-300',  dot: 'bg-violet-500' },
  { value: 'pink',   label: 'Pink',   chip: 'bg-pink-500/15 text-pink-700 dark:text-pink-300',        dot: 'bg-pink-500' },
] as const

export const LABEL_MAX_PER_TASK = 10

export function labelColor(value?: string) {
  return LABEL_COLORS.find(c => c.value === value) ?? LABEL_COLORS[0]
}
