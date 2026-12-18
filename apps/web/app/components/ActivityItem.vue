<script setup lang="ts">
import type { ActivityEntry } from '~/utils/activity'

/**
 * One activity log entry: the person, what they did and when. Tasks link to
 * their project's page and open there (?task=<id>), unless the parent
 * listens for @open-task; deleted tasks are plain text.
 */
const props = defineProps<{
  entry: ActivityEntry
  /** Shown on its project's page: say "the project" instead of its name */
  inProject?: boolean
  /** @open-task: open the task here instead of linking to its project */
  onOpenTask?: (id: number) => void
}>()

const parts = computed(() => describeActivity(props.entry, props.inProject))
const doneMove = computed(() => props.entry.type === 'task.status_changed' && props.entry.details?.to === 'done')
const removal = computed(() => ['task.deleted', 'member.removed'].includes(props.entry.type))

// Relative times are worked out in the browser, so the server's render
// (a moment earlier) doesn't disagree with it
const mounted = ref(false)
onMounted(() => { mounted.value = true })
</script>

<template>
  <li class="flex gap-3">
    <div class="relative shrink-0">
      <span class="flex size-8 items-center justify-center rounded-full bg-surface-2 text-[11px] font-semibold text-fg" :title="entry.user?.name ?? 'Deleted user'">
        {{ entry.user ? initials(entry.user.name) : '?' }}
      </span>
      <span
        :class="[
          'absolute -bottom-1 -right-1 flex size-[18px] items-center justify-center rounded-full ring-2 ring-surface',
          doneMove ? 'bg-success text-white' : removal ? 'bg-danger text-white' : 'bg-accent text-white',
        ]"
        aria-hidden="true"
      >
        <span class="material-symbols-outlined text-[12px]" aria-hidden="true">{{ activityIcon(entry) }}</span>
      </span>
    </div>
    <div class="min-w-0 flex-1">
      <p class="text-sm leading-snug text-muted break-words">
        <span class="font-medium text-fg">{{ entry.user?.name ?? 'Someone' }}</span>
        {{ ' ' }}
        <template v-for="(part, i) in parts" :key="i">
          <template v-if="'task' in part">
            <button
              v-if="part.task.id && onOpenTask"
              type="button"
              class="text-left font-medium text-fg hover:text-accent-fg hover:underline"
              @click="onOpenTask(part.task.id)"
            ><span class="font-mono text-xs text-accent-fg">{{ part.task.code }}</span> {{ part.task.title }}</button>
            <NuxtLink
              v-else-if="part.task.id"
              :to="{ path: `/projects/${part.projectId}`, query: { task: part.task.id } }"
              class="font-medium text-fg hover:text-accent-fg hover:underline"
            ><span class="font-mono text-xs text-accent-fg">{{ part.task.code }}</span> {{ part.task.title }}</NuxtLink>
            <span v-else class="font-medium text-fg"><span class="font-mono text-xs">{{ part.task.code }}</span> {{ part.task.title }}</span>
          </template>
          <NuxtLink v-else-if="'project' in part" :to="`/projects/${part.project.id}`" class="font-medium text-fg hover:text-accent-fg hover:underline">{{ part.project.name }}</NuxtLink>
          <span v-else :class="part.strong && 'font-medium text-fg'">{{ part.text }}</span>
        </template>
      </p>
      <time class="mt-0.5 block text-xs text-muted" :datetime="entry.created_at" :title="fullTime(entry.created_at)">
        {{ mounted ? timeAgo(entry.created_at) : '' }}
      </time>
    </div>
  </li>
</template>
