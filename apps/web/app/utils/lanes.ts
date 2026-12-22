/**
 * Project colours. The API stores the name (Project::COLORS); the light and
 * dark shades are the .lane-* classes in assets/css/main.css.
 */
export const LANE_COLORS = [
  { value: 'amber',  label: 'Amber' },
  { value: 'blue',   label: 'Blue' },
  { value: 'coral',  label: 'Coral' },
  { value: 'green',  label: 'Green' },
  { value: 'violet', label: 'Violet' },
  { value: 'teal',   label: 'Teal' },
  { value: 'pink',   label: 'Pink' },
  { value: 'sand',   label: 'Sand' },
] as const

/** Sets the lane colour for an element and everything in it */
export function laneClass(color?: string | null) {
  return `lane-${LANE_COLORS.some(c => c.value === color) ? color : 'sand'}`
}

/** Whether Home offers to add a task in this project's lane: it has little in it */
export function wantsTasks(project: { status: string, open: number }, projectCount: number) {
  return project.status === 'active' && (project.open === 0 || (projectCount <= 3 && project.open < 3))
}

const WORDS = ['No', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve']

/** 3 → "Three" (or "three"), 13 → "13" */
export function countWord(n: number, lower = false) {
  const word = WORDS[n] ?? String(n)
  return lower ? word.toLowerCase() : word
}
