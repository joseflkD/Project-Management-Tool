<!-- The lane a next project would take, shown on Home and Projects while there are only one or two. -->
<template>
  <NuxtLink
    to="/projects?new=1"
    class="flex min-h-[106px] items-center gap-4 bg-surface-2 px-4 py-5 text-fg transition-colors hover:bg-border focus-visible:outline-none focus-visible:ring-[3px] focus-visible:ring-inset focus-visible:ring-fg sm:px-8"
  >
    <span class="flex size-11 shrink-0 items-center justify-center rounded-full border-2 border-fg" aria-hidden="true"><span class="material-symbols-outlined text-[22px]">add</span></span>
    <span>
      <span class="block text-xl font-bold leading-tight">Start another project</span>
      <span class="mt-0.5 block text-sm text-muted">It gets its own color and its own lane.</span>
    </span>
  </NuxtLink>
</template>
