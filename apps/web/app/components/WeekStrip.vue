<!--
  The next seven days and how much is due on each. Picking a day lists its
  tasks underneath; it starts on the first day after today that has any,
  since today's are already in the list beside it.
-->
<script setup>
const props = defineProps({
  tasks: { type: Array, required: true }, // open ones
  today: { type: String, required: true },
})
const emit = defineEmits(['open'])

const MAX_SHOWN = 4
const days = computed(() => Array.from({ length: 7 }, (_, i) => {
  const day = shiftDay(props.today, i)
  return { day, name: WEEKDAYS[weekday(day)], date: Number(day.slice(8)), tasks: props.tasks.filter(t => t.due_on === day) }
}))
const picked = ref('')
const shown = computed(() => days.value.find(d => d.day === picked.value)
  ?? days.value.find((d, i) => i && d.tasks.length) ?? days.value[0])
const count = d => (d.tasks.length ? `${d.tasks.length} due` : 'nothing due')
const heading = computed(() => (shown.value.day === props.today ? 'Today' : shown.value.day === shiftDay(props.today, 1) ? 'Tomorrow' : dayLabel(shown.value.day)))
</script>

<template>
  <section class="card" aria-labelledby="week-heading">
    <h2 id="week-heading" class="section-title">Next 7 days</h2>
    <div class="-mx-1.5 mt-3 grid grid-cols-7 gap-0.5">
      <button
        v-for="d in days" :key="d.day" type="button" :aria-pressed="shown.day === d.day" :aria-label="`${dayLabel(d.day)}${d.day === today ? ', today' : ''}, ${count(d)}`"
        :class="['flex min-h-[68px] min-w-0 flex-col items-center justify-center rounded-xl border-2 text-xs transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg',
                 d.day === today ? 'bg-sun text-on-sun' : 'text-muted hover:bg-surface-2', shown.day === d.day ? 'border-accent' : 'border-transparent']"
        @click="picked = d.day"
      >
        <span>{{ d.name }}</span>
        <span :class="['text-base font-semibold tabular-nums', d.day !== today && 'text-fg']">{{ d.date }}</span>
        <!-- A dot per task, up to three: the list below has the rest -->
        <span class="mt-0.5 flex h-1.5 gap-0.5"><span v-for="n in Math.min(d.tasks.length, 3)" :key="n" class="size-1.5 rounded-full bg-current"></span></span>
      </button>
    </div>
    <div class="mt-4" aria-live="polite">
      <h3 class="text-sm font-semibold text-fg">{{ heading }}</h3>
      <p v-if="!shown.tasks.length" class="mt-1 text-sm text-muted">Nothing due.</p>
      <ul v-else>
        <li v-for="t in shown.tasks.slice(0, MAX_SHOWN)" :key="t.id" :class="laneClass(t.project?.color)">
          <button type="button" class="-mx-2 flex min-h-10 w-[calc(100%+1rem)] items-center gap-2.5 rounded-lg px-2 py-1.5 text-left text-sm text-fg hover:bg-surface-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg" @click="emit('open', t)">
            <span class="size-[9px] shrink-0 rounded-full bg-lane-strong" aria-hidden="true"></span>
            <span class="line-clamp-2 min-w-0 [overflow-wrap:anywhere]">{{ t.title }}</span>
          </button>
        </li>
      </ul>
      <p v-if="shown.tasks.length > MAX_SHOWN" class="mt-1 text-sm text-muted">And {{ shown.tasks.length - MAX_SHOWN }} more.</p>
    </div>
  </section>
</template>
