# Tasklane – Project Management

Tasklane is a project management tool for developer teams: plan sprints, track work across lanes and ship on time. This repository is the **frontend**, built with [Nuxt 3](https://nuxt.com) (using the Nuxt 4 `app/` directory layout) and Tailwind CSS.

It talks to a separate **Laravel API using Sanctum** token authentication. That backend isn't in this repository and has to be running for login, signup and the dashboard to work.

## Getting started

Requirements: Node.js 18+ and npm.

```bash
npm install
cp .env.example .env   # then set NUXT_PUBLIC_API_BASE if needed
npm run dev            # http://localhost:3000
```

### Configuration

| Variable               | Default                     | Description                                   |
| ---------------------- | --------------------------- | --------------------------------------------- |
| `NUXT_PUBLIC_API_BASE` | `http://localhost:8000/api` | Base URL of the Laravel API, with the `/api` prefix |

## Scripts

| Command            | What it does                     |
| ------------------ | -------------------------------- |
| `npm run dev`      | Start the dev server             |
| `npm run build`    | Production build into `.output/` |
| `npm run preview`  | Preview the production build     |
| `npm run generate` | Static site generation           |

## Project structure

```
app/
  pages/        login, signup, dashboard (index redirects to /login)
  layouts/      default (sidebar + header), auth (bare)
  components/   AppHeader, AppSidebar, AppSidebarItem, BrandLogo,
                ThemeToggle, SocialLoginButtons
  composables/  useAuth (Sanctum login/register/logout/me), useApi
  middleware/   auth – redirects to /login when not signed in
  assets/css/   design tokens (colours) and shared styles
  app.config.ts feature flags (social login, password reset)
public/         static files
```

## Theming

Tasklane has a light and a dark theme. It follows the system setting until the user picks one with the toggle in the header (system → light → dark), handled by `@nuxtjs/color-mode`.

All colours are design tokens defined once in [`app/assets/css/main.css`](app/assets/css/main.css), as `:root` (light) and `.dark` (dark) CSS variables. `tailwind.config.js` maps them to Tailwind colours:

| Class colour | Used for |
| --- | --- |
| `bg`, `surface`, `surface-2` | Page background, cards and panels, inputs and hovers |
| `border` | Borders and dividers |
| `fg`, `muted` | Main and secondary text |
| `accent` (`accent-hover`) | Violet fills: buttons, bars, active backgrounds |
| `accent-fg` | Violet text and links (lighter in dark mode, so it stays readable) |
| `success`, `warning`, `danger` | Status colours |

Use the token classes (`bg-surface`, `text-muted`, `bg-accent/10` …) instead of hex values or `dark:` variants. Changing a colour in `main.css` updates both themes everywhere. Shared form and button styles (`field-input`, `btn-primary`, `btn-secondary`) are in the same file.

## Backend endpoints used

All paths are relative to `NUXT_PUBLIC_API_BASE`:

- `POST /auth/register`, `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`
- `GET /dashboard/stats`, `GET /dashboard/activity`, `GET /tasks/my`

The login token is stored in the `sanctum_token` cookie and sent as a `Bearer` header.
