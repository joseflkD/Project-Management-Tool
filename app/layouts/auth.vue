<!-- layouts/auth.vue — minimal layout for login/signup (no sidebar) -->
<template>
  <div class="relative min-h-screen bg-bg text-fg">
    <div class="absolute right-4 top-4 z-20">
      <ThemeToggle />
    </div>
    <slot />
  </div>
</template>
