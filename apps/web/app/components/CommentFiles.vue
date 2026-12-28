<!--
  A comment's files: images as pictures that open in a new tab, the rest as
  links that download. With `removable` (writing or editing) each has a
  remove button and emits `remove`. Files not posted yet have no links.
-->
<script setup>
defineProps({
  files:     { type: Array, required: true }, // from the API, or { key, name, size, is_image, preview, progress }
  removable: { type: Boolean, default: false },
  disabled:  { type: Boolean, default: false },
})
defineEmits(['remove'])
</script>

<template>
  <ul class="flex flex-wrap gap-2" aria-label="Files">
    <li v-for="f in files" :key="f.key ?? f.id" :class="['relative max-w-full', !f.is_image && 'w-full']">
      <component
        :is="f.url ? 'a' : 'div'" v-bind="f.url ? { href: f.is_image ? f.url : f.download_url, target: f.is_image ? '_blank' : undefined, rel: 'noopener' } : {}"
        :title="f.name"
        :class="['block overflow-hidden rounded-lg border border-border', f.url && 'hover:border-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent', !f.is_image && 'flex min-h-11 items-center gap-2.5 px-3 py-1.5', !f.is_image && removable && 'pr-11']"
      >
        <template v-if="f.is_image">
          <img :src="f.preview ?? f.url" alt="" loading="lazy" :class="['block bg-surface-2 object-cover', removable ? 'size-20' : 'h-28 w-auto min-w-16 max-w-full']" />
          <span class="sr-only">{{ f.name }}{{ f.url ? ' (opens in a new tab)' : '' }}</span>
        </template>
        <template v-else>
          <span class="material-symbols-outlined shrink-0 text-[20px] text-muted" aria-hidden="true">{{ fileIcon(f.name) }}</span>
          <span class="min-w-0 flex-1 truncate text-sm font-medium text-fg">{{ f.name }}<span v-if="f.url" class="sr-only"> (downloads)</span></span>
          <span class="shrink-0 text-xs text-muted">{{ formatBytes(f.size) }}</span>
        </template>
      </component>
      <div
        v-if="f.uploading" class="absolute inset-x-1.5 bottom-1.5 h-1 overflow-hidden rounded-full bg-surface-2"
        role="progressbar" :aria-valuenow="Math.round(f.progress * 100)" aria-valuemin="0" aria-valuemax="100" :aria-label="`Uploading ${f.name}`"
      >
        <div class="h-full bg-accent transition-[width] duration-150 ease-out" :style="{ width: `${Math.round(f.progress * 100)}%` }"></div>
      </div>
      <button
        v-if="removable" type="button" :disabled="disabled" :aria-label="`Remove ${f.name}`" title="Remove"
        :class="['group absolute right-0 flex items-center justify-center rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-fg disabled:opacity-50', f.is_image ? 'top-0 size-10 items-start justify-end p-1' : 'inset-y-0 w-11']"
        @click="$emit('remove', f)"
      >
        <span class="flex size-6 items-center justify-center rounded-full bg-fg text-bg"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span></span>
      </button>
    </li>
  </ul>
</template>
