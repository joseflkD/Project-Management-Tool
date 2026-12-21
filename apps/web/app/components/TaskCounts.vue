<!-- A task's checklist progress, comments and files, as small icons with numbers. Shows nothing when all are zero. -->
<script setup>
const props = defineProps({ task: { type: Object, required: true } })
const complete = computed(() => props.task.checklist_total && props.task.checklist_done === props.task.checklist_total)
const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`
</script>

<template>
  <span v-if="task.checklist_total || task.comments_count || task.attachments_count" class="flex shrink-0 items-center gap-2.5">
    <span
      v-if="task.checklist_total"
      :class="['flex items-center gap-0.5 tabular-nums', complete && 'font-semibold text-success']"
      :title="`Checklist: ${task.checklist_done} of ${task.checklist_total} done`"
    >
      <span class="material-symbols-outlined text-[15px]" aria-hidden="true">{{ complete ? 'check_box' : 'checklist' }}</span>{{ task.checklist_done }}/{{ task.checklist_total }}<span class="sr-only"> checklist steps done</span>
    </span>
    <span v-if="task.comments_count" class="flex items-center gap-0.5" :title="plural(task.comments_count, 'comment', 'comments')">
      <span class="material-symbols-outlined text-[15px]" aria-hidden="true">chat_bubble</span>{{ task.comments_count }}<span class="sr-only"> {{ task.comments_count === 1 ? 'comment' : 'comments' }}</span>
    </span>
    <span v-if="task.attachments_count" class="flex items-center gap-0.5" :title="plural(task.attachments_count, 'file', 'files')">
      <span class="material-symbols-outlined text-[15px]" aria-hidden="true">attach_file</span>{{ task.attachments_count }}<span class="sr-only"> {{ task.attachments_count === 1 ? 'file' : 'files' }}</span>
    </span>
  </span>
</template>
