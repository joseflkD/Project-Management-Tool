# Syntra – Project Management

Syntra is a project management tool for developer teams. This repository is the **frontend**, built with [Nuxt 3](https://nuxt.com) (using the Nuxt 4 `app/` directory layout) and Tailwind CSS.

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
  components/   AppHeader, AppSidebar, AppSidebarItem
  composables/  useAuth (Sanctum login/register/logout/me), useApi
  middleware/   auth – redirects to /login when not signed in
  assets/css/   global styles
public/         static files
```

## Backend endpoints used

All paths are relative to `NUXT_PUBLIC_API_BASE`:

- `POST /auth/register`, `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`
- `GET /dashboard/stats`, `GET /dashboard/activity`, `GET /tasks/my`

The login token is stored in the `sanctum_token` cookie and sent as a `Bearer` header.
