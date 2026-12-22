<!--
  Home: what's late and what's coming, in one sentence, then every open task
  in your projects by due date. A timeline on wide screens, a list of days on
  narrow ones. ?mine=1 keeps only your own tasks.
-->
<script setup>
definePageMeta({ middleware: 'auth' })
useHead({ title: 'Home – Tasklane' })

const route = useRoute()
const { user } = useAuth()
const today = useToday()
const options = { baseURL: useRuntimeConfig().public.apiBase, headers: useApiHeaders() }
const { data, error, refresh } = useFetch('/timeline', options)
const { data: activity, error: activityError, refresh: refreshActivity } = useFetch('/dashboard/activity', options)
const { refresh: refreshTaskCounts } = useMyTaskCounts()

const mine = computed(() => route.query.mine === '1')
const setMine = value => navigateTo({ query: { ...route.query, mine: value ? '1' : undefined } }, { replace: true })

const projects = computed(() => data.value?.projects ?? [])
const tasks = computed(() => (data.value?.tasks ?? []).filter(t => !mine.value || t.assignee?.id === user.value?.id))

// "Two tasks are late, and four land on Thursday."
const headline = computed(() => {
  if (!tasks.value.length) {
    if (mine.value) return 'Nothing is on your plate.'
    return projects.value.length === 1 ? `What's next for ${projects.value[0].name}?` : "What's next?"
  }
  const late = tasks.value.filter(t => t.due_on && t.due_on < today.value).length
  const are = late === 1 ? 'is' : 'are'
  const lateText = mine.value
    ? (late ? `${countWord(late)} of yours ${are} late` : 'Nothing of yours is late')
    : (late ? `${countWord(late)} ${late === 1 ? 'task' : 'tasks'} ${are} late` : 'Nothing is late')

  // The busiest day of the coming week, the soonest if there's a tie
  let busiest = null
  for (let i = 0; i < 7; i++) {
    const day = shiftDay(today.value, i)
    const count = tasks.value.filter(t => t.due_on === day).length
    if (count > (busiest?.count ?? 0)) busiest = { day, count, i }
  }
  if (!busiest) return `${lateText}, and nothing${late ? ' else' : ''} is due this week.`
  const day = busiest.i === 0 ? 'today' : busiest.i === 1 ? 'tomorrow' : `on ${dayLabel(busiest.day).split(',')[0]}`
  return `${lateText}, and ${countWord(busiest.count, true)} ${busiest.count === 1 ? 'lands' : 'land'} ${day}.`
})

// The picked task's details; to begin with, the most pressing one
const pickedId = ref(null)
const picked = computed(() => tasks.value.find(t => t.id === pickedId.value) ?? tasks.value[0] ?? null)
const pickedDue = computed(() => {
  const on = picked.value?.due_on
  if (!on) return 'No date yet'
  if (on < today.value) return `Late, was ${dayLabel(on, 'short')}`
  if (on === today.value) return 'Today'
  return dayLabel(on, 'short')
})

const taskDialog = reactive({ open: false, task: null, project: null, dueDate: '' })
const openTask = task => Object.assign(taskDialog, { open: true, task, project: null, dueDate: '' })
const addTask = ({ project, day }) => Object.assign(taskDialog, { open: true, task: null, project, dueDate: day })
const assigneeId = computed(() => mine.value ? user.value?.id : null) // so it shows up under Just mine
async function onTaskChanged() {
  taskDialog.open = false
  await Promise.all([refresh(), refreshActivity(), refreshTaskCounts()])
}
</script>

<template>
  <div class="pb-16">
    <div v-if="error" class="page flex flex-col items-center gap-3 !pt-24 text-center">
      <p class="section-title">Couldn't load your tasks.</p>
      <button type="button" class="btn-secondary" @click="refresh()">Try again</button>
    </div>

    <div v-else-if="!data" class="pt-9" aria-hidden="true">
      <div class="mx-4 mb-8 h-11 max-w-2xl animate-pulse rounded-xl bg-surface-2 sm:mx-8"></div>
      <div v-for="n in 3" :key="n" class="mb-[3px] h-32 animate-pulse bg-surface-2"></div>
    </div>

    <div v-else-if="!projects.length" class="page !pt-16">
      <h1 class="page-title max-w-3xl">Start with a project, then fill its lane.</h1>
      <p class="mt-4 max-w-xl text-base text-muted">Each project gets its own color, and its tasks line up here by due date. Projects others add you to show up too.</p>
      <NuxtLink to="/projects?new=1" class="btn-primary mt-7">Create a project</NuxtLink>
    </div>

    <template v-else>
      <div class="flex flex-col gap-5 px-4 pb-6 pt-7 sm:px-8 sm:pt-9 lg:flex-row lg:items-center lg:justify-between lg:gap-10">
        <h1 class="page-title max-w-[1000px]">{{ headline }}</h1>
        <div class="segmented self-start lg:self-auto" role="group" aria-label="Whose tasks">
          <button type="button" :aria-pressed="!mine" @click="setMine(false)">Everyone</button>
          <button type="button" :aria-pressed="mine" @click="setMine(true)">Just mine</button>
        </div>
      </div>

      <div class="hidden min-[1180px]:block">
        <HomeTimeline :selected="picked?.id" :projects="projects" :tasks="tasks" :today="today" :my-id="user?.id" @update:selected="pickedId = $event" @open="openTask" :assignee-id="assigneeId" @add="addTask" @added="onTaskChanged" />

        <!-- The picked task. Stays in view when there are many projects. -->
        <section v-if="picked" aria-label="Selected task" class="sticky bottom-0 z-10 flex items-center justify-between gap-10 border-b border-border bg-bg px-8 py-6">
          <div class="min-w-0" aria-live="polite">
            <h2 class="line-clamp-2 text-2xl font-semibold leading-tight tracking-[-0.01em] text-fg">{{ picked.title }}</h2>
            <p class="mt-1 truncate text-sm text-muted">{{ picked.code }} in {{ picked.project.name }}</p>
          </div>
          <div class="flex shrink-0 items-center gap-10">
            <dl class="flex gap-9 text-sm">
              <div><dt class="text-muted">Due</dt><dd class="font-semibold text-fg">{{ pickedDue }}</dd></div>
              <div><dt class="text-muted">With</dt><dd class="max-w-40 truncate font-semibold text-fg">{{ picked.assignee ? (picked.assignee.id === user?.id ? 'You' : picked.assignee.name) : 'Nobody yet' }}</dd></div>
              <div><dt class="text-muted">Stage</dt><dd class="font-semibold text-fg">{{ picked.status_label }}</dd></div>
              <div><dt class="text-muted">Priority</dt><dd class="font-semibold capitalize text-fg">{{ picked.priority }}</dd></div>
              <div v-if="picked.checklist_total"><dt class="text-muted">Checklist</dt><dd class="font-semibold text-fg">{{ picked.checklist_done }} of {{ picked.checklist_total }} steps</dd></div>
            </dl>
            <button type="button" class="btn-secondary" @click="openTask(picked)">Open task</button>
          </div>
        </section>
      </div>
      <HomeDayList class="min-[1180px]:hidden" :projects="projects" :tasks="tasks" :today="today" :my-id="user?.id" :assignee-id="assigneeId" @open="openTask" @added="onTaskChanged" />

      <section aria-labelledby="activity-heading" class="flex flex-col gap-5 px-4 pt-9 sm:px-8 lg:flex-row lg:gap-12">
        <h2 id="activity-heading" class="section-title shrink-0 lg:w-[148px]">Latest activity</h2>
        <div v-if="activityError" class="text-sm text-muted">
          Couldn't load the activity.
          <button type="button" class="link-button" @click="refreshActivity()">Try again</button>
        </div>
        <p v-else-if="activity && !activity.length" class="text-sm text-muted">Nothing yet. Changes to your projects' tasks and members will show up here.</p>
        <ul v-else class="grid flex-1 gap-x-10 gap-y-5 md:grid-cols-2 xl:grid-cols-3">
          <ActivityItem v-for="entry in (activity ?? []).slice(0, 9)" :key="entry.id" :entry="entry" />
        </ul>
      </section>
    </template>

    <TaskFormModal
      :open="taskDialog.open"
      :task="taskDialog.task"
      :project="taskDialog.project"
      :default-due-date="taskDialog.dueDate"
      @close="taskDialog.open = false"
      @saved="onTaskChanged"
      @deleted="onTaskChanged"
    />
  </div>
</template>
