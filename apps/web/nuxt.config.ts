// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2024-11-01',
  devtools: { enabled: true },

  // 3200 instead of Nuxt's default 3000, which other local projects use
  devServer: { port: 3200 },

  vite: {
    server: {
      // Pin Vite's live-reload socket to its own port. Left to pick one, it
      // took 3200 on the address family Nuxt wasn't using, so some requests
      // to localhost:3200 got "426 Upgrade Required" instead of the app.
      hmr: { port: 24710 },
    },
  },

  // Nuxt 4 future compatibility
  future: {
    compatibilityVersion: 4,
  },

  modules: [
    '@nuxtjs/tailwindcss',
    '@nuxtjs/color-mode',
  ],

  // Light/dark theme: follows the OS setting until the user picks one.
  // classSuffix '' puts a plain `dark` class on <html> for Tailwind.
  colorMode: {
    preference: 'system',
    fallback: 'dark',
    classSuffix: '',
    storageKey: 'tasklane-color-mode',
  },

  // Runtime config: NUXT_PUBLIC_API_BASE env var overrides this
  runtimeConfig: {
    public: {
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'http://localhost:8200/api',
    },
  },

  // Link Google Fonts + Material Symbols
  app: {
    head: {
      htmlAttrs: { lang: 'en' },
      title: 'Tasklane – Project Management',
      meta: [
        { name: 'description', content: 'Tasklane is a project management tool for developer teams: plan work, track it across lanes and ship on time.' },
      ],
      link: [
        { rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' },
        {
          rel: 'stylesheet',
          href: 'https://fonts.googleapis.com/css2?family=Schibsted+Grotesk:wght@400;500;600;700&display=swap',
        },
        {
          rel: 'stylesheet',
          href: 'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200',
        },
      ],
    },
  },

  css: ['@/assets/css/main.css'],
})
