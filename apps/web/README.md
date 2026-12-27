# Tasklane web app

The Tasklane UI: [Nuxt 3](https://nuxt.com) (using the Nuxt 4 `app/` directory layout) and Tailwind CSS. It talks to the Laravel API in [`../api`](../api) with Sanctum token authentication. See the [root README](../../README.md) for running both together.

## Getting started

Requirements: Node.js 18+ and npm. From this folder (`apps/web`):

```bash
npm install
cp .env.example .env   # then set NUXT_PUBLIC_API_BASE if needed
npm run dev            # http://localhost:3200
```

### Configuration

| Variable               | Default                     | Description                                   |
| ---------------------- | --------------------------- | --------------------------------------------- |
| `NUXT_PUBLIC_API_BASE` | `http://localhost:8200/api` | Base URL of the Laravel API, with the `/api` prefix |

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
| `page`, `side` | The page behind the cards, and the menu (white text on it) |
| `bg`, `surface`, `surface-2` | Cards and fields, dialogs and menus, fills and hovers |
| `sun` (`on-sun` for its text) | The main button and today |
| `border` | Borders and dividers |
| `fg`, `muted` | Main and secondary text |
| `accent` (`accent-hover`) | Slate fills: ticks, bars, selected things |
| `accent-fg` | Slate text and links (lighter in dark mode, so it stays readable) |
| `success`, `warning`, `danger` | Status colours |

Use the token classes (`bg-surface`, `text-muted`, `bg-accent/10` …) instead of hex values or `dark:` variants. Changing a colour in `main.css` updates both themes everywhere. Shared form and button styles (`field-input`, `btn-primary`, `btn-secondary`) are in the same file.

## Backend endpoints used

All paths are relative to `NUXT_PUBLIC_API_BASE`:

- `POST /auth/register`, `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`
- `GET /dashboard/stats`, `GET /dashboard/activity`, `GET /tasks/my`
- `GET /notifications` (once a minute while the tab is showing), `POST /notifications/{id}/read`, `POST /notifications/read-all`

The login token is stored in the `sanctum_token` cookie and sent as a `Bearer` header. Whether the side menu is minimized to icons is kept in `tasklane-menu-small`, and whether projects' activity is folded away in `tasklane-activity-hidden`. Task stages folded away in a project's list are kept for each project in `tasklane-project-folded`.
