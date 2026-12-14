# Tasklane – Project Management

Tasklane is a project management tool for developer teams: plan sprints, track work across lanes and ship on time.

This is a monorepo with two apps:

| Folder | What it is | Local URL |
| --- | --- | --- |
| [`apps/web`](apps/web) | The UI: Nuxt 3 + Tailwind CSS | http://localhost:3200 |
| [`apps/api`](apps/api) | The API: Laravel 13 + Sanctum, with a [Filament](https://filamentphp.com) admin panel at `/admin` | http://localhost:8200 |

The database is PostgreSQL: a Docker container locally, [Supabase](https://supabase.com) in production.

## Running locally

Requirements: [Docker Desktop](https://www.docker.com/products/docker-desktop/) (running) and Node.js 18+. PHP isn't needed on your machine; the API runs in Docker.

**1. API and database** (from the repo root):

```bash
cp apps/api/.env.example apps/api/.env
docker compose up -d                                   # Postgres + API
docker compose exec api composer install               # installs apps/api/vendor
docker compose exec api php artisan key:generate
docker compose exec api php artisan migrate --seed     # tables + the admin user
```

**2. Web app:**

```bash
cd apps/web
cp .env.example .env
npm install
npm run dev
```

Then open http://localhost:3200 and log in as the admin below, or create an account. Locally the seeder also adds sample projects and tasks, so the dashboard has data.

**Admin panel:** http://localhost:8200/admin, signing in with `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `apps/api/.env` (local test values; the seeder creates or updates that user). Other users can be made admins there.

### Ports

Chosen so they don't clash with other local projects using the usual defaults:

| Service | Host port |
| --- | --- |
| Web (Nuxt dev server) | 3200 |
| API | 8200 |
| Postgres | 5442 (user, password and database: `tasklane`) |

### Everyday commands

```bash
docker compose up -d / docker compose down     # start / stop (data is kept in a Docker volume)
docker compose exec api php artisan test       # API tests
docker compose exec api php artisan migrate    # after adding a migration
docker compose logs -f api                     # API logs
npm --prefix apps/web run build                # check the web build
```

## Deploying (Vercel + Supabase)

Both apps deploy to Vercel as **two projects connected to this repo**, each with its own Root Directory.

### Web (`apps/web`)

In the Vercel project, set **Settings → Build and Deployment → Root Directory = `apps/web`**, and the environment variable `NUXT_PUBLIC_API_BASE` to the API's URL plus `/api`.

### API (`apps/api`)

The API runs as a container on Vercel: Vercel builds [`apps/api/Dockerfile`](apps/api/Dockerfile) (FrankenPHP) as described in [`apps/api/vercel.json`](apps/api/vercel.json).

1. Create a Supabase project (choose the region closest to your Vercel functions). In **Connect**, copy the **transaction pooler** connection string (port 6543).
2. Create a second Vercel project from this repo with **Root Directory = `apps/api`**.
3. Set its environment variables:

   | Variable | Value |
   | --- | --- |
   | `APP_KEY` | `base64:…` from `php artisan key:generate --show` (keep it stable) |
   | `APP_URL` | The API's https URL |
   | `DB_CONNECTION` | `pgsql` |
   | `DB_URL` | The Supabase pooler URL, ending in `?sslmode=require` |
   | `DB_EMULATE_PREPARES` | `true` (needed with the transaction pooler) |
   | `FRONTEND_URLS` | The web app's URL(s), comma-separated |

   `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=stderr` and the database session, cache and sync queue drivers are already set in the Dockerfile.
4. Run the migrations against Supabase from your machine (not at container start-up):

   ```bash
   docker compose run --rm -e DB_URL="<supabase url>" -e DB_EMULATE_PREPARES=true api php artisan migrate --force
   ```

   Every table gets Row Level Security turned on automatically after migrations, so Supabase's public API can't read them.
5. Point the web project's `NUXT_PUBLIC_API_BASE` at the API.

What to keep in mind on Vercel: instances start and stop on demand, so nothing written to the container's disk is kept (store uploads in object storage such as Supabase Storage), there is no always-running queue worker or scheduler (use Vercel Cron to call an endpoint), and the first request after a quiet period is slower. Check whether containers cost extra on your Vercel plan.

## More

- [Web app README](apps/web/README.md): project structure, theming and design tokens
- [API README](apps/api/README.md): endpoints, configuration and admin panel
