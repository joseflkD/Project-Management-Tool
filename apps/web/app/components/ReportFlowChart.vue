<!--
  Tasks created and completed per day or week: two lines on one count axis.
  Hover (or focus and use the arrow keys) for the numbers at any point.
  Both lines are named at their ends as well as in the legend, so colour is
  never the only way to tell them apart.
-->
<script setup>
const props = defineProps({
  buckets: { type: Array, required: true }, // [{ from, to, created, completed }]
  weekly:  { type: Boolean, default: false },
})

const SERIES = [
  { key: 'completed', name: 'Completed', color: 'rgb(var(--chart-1))' },
  { key: 'created',   name: 'Created',   color: 'rgb(var(--chart-2))' },
]
const HEIGHT = 240
const PAD = { top: 12, right: 104, bottom: 28, left: 36 }

// Follow the card's width
const box = ref(null)
const width = ref(640)
let observer
onMounted(() => {
  observer = new ResizeObserver(([entry]) => { width.value = Math.max(280, entry.contentRect.width) })
  observer.observe(box.value)
})
onBeforeUnmount(() => observer?.disconnect())

const plotW = computed(() => width.value - PAD.left - PAD.right)
const plotH = HEIGHT - PAD.top - PAD.bottom

// A whole-number axis in four even steps
const axis = computed(() => {
  const max = Math.max(1, ...props.buckets.flatMap(b => [b.created, b.completed]))
  const step = Math.max(1, Math.ceil(max / 4))
  return { max: step * 4, ticks: [0, 1, 2, 3, 4].map(i => i * step) }
})
const x = i => PAD.left + (props.buckets.length < 2 ? plotW.value / 2 : (i / (props.buckets.length - 1)) * plotW.value)
const y = v => PAD.top + plotH - (v / axis.value.max) * plotH

const lines = computed(() => SERIES.map(s => ({
  ...s,
  d: props.buckets.map((b, i) => `${i ? 'L' : 'M'}${x(i).toFixed(1)},${y(b[s.key]).toFixed(1)}`).join(''),
  last: props.buckets.at(-1)?.[s.key] ?? 0,
})))

// End labels: at their line's end, but kept inside the plot and at least
// one line of text apart when the lines finish close together
const endLabels = computed(() => {
  const gap = 16
  const top = PAD.top + 6
  const bottom = PAD.top + plotH - 4
  const [upper, lower] = lines.value
    .map(l => ({ ...l, ly: Math.min(Math.max(y(l.last), top), bottom) }))
    .sort((a, b) => a.ly - b.ly)
  if (lower.ly - upper.ly < gap) {
    const mid = (upper.ly + lower.ly) / 2
    lower.ly = Math.min(mid + gap / 2, bottom)
    upper.ly = lower.ly - gap
    if (upper.ly < top) {
      upper.ly = top
      lower.ly = top + gap
    }
  }
  return [upper, lower]
})

// Date labels along the bottom, one per ~64px so they never touch,
// always including the last
const xLabels = computed(() => {
  const n = props.buckets.length
  const fit = Math.max(2, Math.floor(plotW.value / 64))
  const every = Math.max(1, Math.ceil(n / fit))
  return props.buckets
    .map((b, i) => ({ i, text: shortDate(b.from) }))
    .filter(({ i }) => (n - 1 - i) % every === 0)
})

function rangeText(b) {
  return b.from === b.to ? shortDate(b.from) : `${shortDate(b.from)} – ${shortDate(b.to)}`
}

// Hover and keyboard
const active = ref(null)
function onMove(event) {
  const rect = event.currentTarget.getBoundingClientRect()
  const px = event.clientX - rect.left
  const n = props.buckets.length
  active.value = n < 2 ? 0 : Math.min(n - 1, Math.max(0, Math.round(((px - PAD.left) / plotW.value) * (n - 1))))
}
function onKey(event) {
  const n = props.buckets.length
  if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
    event.preventDefault()
    const step = event.key === 'ArrowRight' ? 1 : -1
    active.value = Math.min(n - 1, Math.max(0, (active.value ?? (step > 0 ? -1 : n)) + step))
  } else if (event.key === 'Escape') {
    active.value = null
  }
}
const tip = computed(() => {
  if (active.value === null) return null
  const b = props.buckets[active.value]
  const left = x(active.value)
  return { b, left, flip: left > width.value - 180 }
})
</script>

<template>
  <div>
    <ul class="mb-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-muted" aria-label="Legend">
      <li v-for="s in SERIES" :key="s.key" class="flex items-center gap-1.5">
        <span class="h-0.5 w-4 rounded-full" :style="{ background: s.color }"></span>{{ s.name }}
      </li>
    </ul>

    <div ref="box" class="relative">
      <svg
        :width="width"
        :height="HEIGHT"
        role="img"
        tabindex="0"
        :aria-label="`Tasks created and completed per ${weekly ? 'week' : 'day'}. Use the left and right arrow keys to read each ${weekly ? 'week' : 'day'}.`"
        class="block touch-none rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/60"
        @pointermove="onMove"
        @pointerleave="active = null"
        @keydown="onKey"
        @blur="active = null"
      >
        <!-- Grid and axis -->
        <g class="text-[11px]" style="font-variant-numeric: tabular-nums">
          <template v-for="t in axis.ticks" :key="t">
            <line :x1="PAD.left" :x2="PAD.left + plotW" :y1="y(t)" :y2="y(t)"
                  :stroke="t === 0 ? 'rgb(var(--muted) / 0.45)' : 'rgb(var(--border))'" stroke-width="1" shape-rendering="crispEdges" />
            <text :x="PAD.left - 8" :y="y(t)" dy="0.32em" text-anchor="end" fill="rgb(var(--muted))">{{ t }}</text>
          </template>
          <text v-for="l in xLabels" :key="l.i" :x="x(l.i)" :y="HEIGHT - 8" text-anchor="middle" fill="rgb(var(--muted))">{{ l.text }}</text>
        </g>

        <!-- Crosshair -->
        <line v-if="tip" :x1="tip.left" :x2="tip.left" :y1="PAD.top" :y2="PAD.top + plotH" stroke="rgb(var(--muted) / 0.5)" stroke-width="1" />

        <!-- Lines -->
        <path v-for="l in lines" :key="l.key" :d="l.d" fill="none" :stroke="l.color" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />

        <!-- Hover markers, ringed with the card colour so they stand off the lines -->
        <template v-if="tip">
          <circle v-for="l in lines" :key="l.key" :cx="tip.left" :cy="y(tip.b[l.key])" r="4.5" :fill="l.color" stroke="rgb(var(--surface))" stroke-width="2" />
        </template>

        <!-- Names at the line ends -->
        <g class="text-xs">
          <g v-for="l in endLabels" :key="l.key">
            <line :x1="PAD.left + plotW + 6" :x2="PAD.left + plotW + 16" :y1="l.ly" :y2="l.ly" :stroke="l.color" stroke-width="2" stroke-linecap="round" />
            <text :x="PAD.left + plotW + 21" :y="l.ly" dy="0.32em" fill="rgb(var(--fg))">
              {{ l.name }} <tspan font-weight="600">{{ l.last }}</tspan>
            </text>
          </g>
        </g>
      </svg>

      <!-- Tooltip -->
      <div
        v-if="tip"
        class="pointer-events-none absolute top-2 z-10 w-40 rounded-lg border border-border bg-surface px-3 py-2 text-xs shadow-lg"
        :style="tip.flip ? { left: `${tip.left - 172}px` } : { left: `${tip.left + 12}px` }"
        aria-hidden="true"
      >
        <p class="mb-1 font-semibold text-fg">{{ rangeText(tip.b) }}</p>
        <p v-for="s in SERIES" :key="s.key" class="flex items-center gap-1.5 text-muted">
          <span class="h-0.5 w-3 rounded-full" :style="{ background: s.color }"></span>
          {{ s.name }}
          <span class="ml-auto font-semibold text-fg" style="font-variant-numeric: tabular-nums">{{ tip.b[s.key] }}</span>
        </p>
      </div>
      <p class="sr-only" aria-live="polite">
        <template v-if="tip">{{ rangeText(tip.b) }}: {{ tip.b.completed }} completed, {{ tip.b.created }} created.</template>
      </p>
    </div>
  </div>
</template>
