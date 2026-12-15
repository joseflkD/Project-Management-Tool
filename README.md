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
docker compose exec api php artisan key:generate
docker compose exec api php artisan migrate --seed     # tables + the admin user
```

The API's PHP dependencies (`vendor/`) live in a Docker volume rather than in `apps/api`, because Docker Desktop reads thousands of files from your drive slowly. The container installs them on its first start, which takes a few minutes; `docker compose logs -f api` shows the progress. Later it reinstalls by itself whenever `composer.lock` changes. If your editor needs `vendor/` for autocompletion, run `composer install` in `apps/api` on your machine too: Docker ignores that copy.

**2. Web app:**

```bash
cd apps/web
cp .env.example .env
npm install
npm run dev
```

Then open http://localhost:3200 and log in as the admin below, or create an account. Locally the seeder also adds sample projects and tasks, so the dashboard has data.

**Emails:** everything the API sends locally, such as project invitations and password reset links, lands in Mailpit at http://localhost:8225, never in real inboxes.

**Admin panel:** http://localhost:8200/admin, signing in with `ADMIN_EMAIL` / `ADMIN_PASSWORD` from `apps/api/.env` (local test values; the seeder creates or updates that user). Other users can be made admins there.

### Ports

Chosen so they don't clash with other local projects using the usual defaults:

| Service | Host port |
| --- | --- |
| Web (Nuxt dev server) | 3200 |
| API | 8200 |
| Postgres | 5442 (user, password and database: `tasklane`) |
| Mail inbox (Mailpit) | 8225 |

### Everyday commands

```bash
docker compose up -d / docker compose down     # start / stop (data is kept in a Docker volume)
docker compose exec api php artisan test       # API tests
docker compose exec api php artisan migrate    # after adding a migration
docker compose logs -f api                     # API logs
npm --prefix apps/web run build                # check the web build
```

## Deploying (Vercel + Supabase)

Production runs on two Vercel projects connected to this repo, plus a Supabase database. Keep all three in the same region (this project uses Singapore: Supabase `ap-southeast-1`, Vercel `sin1`).

| Piece | Where | Address |
| --- | --- | --- |
| Web app | Vercel project `tasklane`, Root Directory `apps/web` | https://tasklane-hq.vercel.app |
| API + admin panel | Vercel project `tasklane-api`, Root Directory `apps/api` | https://tasklane-hq-api.vercel.app (admin at `/admin`) |
| Database | Supabase project `tasklane` | Postgres 17 |

Vercel's team addresses (`<project>-<team>.vercel.app`) sit behind Vercel's login, so each project gets a public `.vercel.app` domain under **Domains → Add Existing**.

### Two local settings files

Both live in `apps/api`, are ignored by Git, and contain secrets. Copy each from its `.example` template. Write values without quotes and save with LF line endings (Docker would otherwise read a stray carriage return into every value).

| File | Used for |
| --- | --- |
| `.env.supabase` (from [`.env.supabase.example`](apps/api/.env.supabase.example)) | Running artisan commands against Supabase from your machine: migrations and the admin seeder. Uses the **session pooler** (port 5432). |
| `.env.vercel` (from [`.env.vercel.example`](apps/api/.env.vercel.example)) | The API project's environment variables on Vercel (import it with **Import .env**). Uses the **transaction pooler** (port 6543) with `DB_EMULATE_PREPARES=true`. |

Supabase's **Connect → Direct** dialog shows the direct connection (`db.<ref>.supabase.co`) by default. That address is IPv6-only, which Docker on Windows and Vercel can't reach, so use the pooler addresses: `postgres.<ref>` as the user, `aws-<n>-<region>.pooler.supabase.com` as the host.

### Running commands against Supabase

Start Docker Desktop and build the API image once (`docker compose up -d` does it), then from the repo root in PowerShell:

```powershell
docker run --rm --env-file apps/api/.env.supabase -v "${PWD}/apps/api:/app" -w /app tasklane-api php artisan migrate --force
```

Swap the last part for `php artisan db:seed --force` to create or update the admin from `ADMIN_EMAIL` / `ADMIN_PASSWORD`, or `php artisan db:show` to check the connection. `.env.supabase` sets `APP_ENV=production`, so the local demo data is never seeded there. In Git Bash, prefix the command with `MSYS_NO_PATHCONV=1`.

Every table gets Row Level Security turned on after each migration run, so Supabase's own REST API can't read them.

**When a PR adds a migration, run `migrate` against Supabase before or right after merging it.** Migrations never run on container start-up.

### Setting it up from scratch

1. **Supabase:** create the project (generate a letters-and-digits password; you can turn the Data API off, since the app connects directly). Fill in `.env.supabase`, then run `migrate --force` and `db:seed --force` as above.
2. **API on Vercel:** fill in `.env.vercel`: a new `APP_KEY` from `php artisan key:generate --show`, the transaction pooler URL, `APP_URL` and `FRONTEND_URLS` (the web app's addresses, comma-separated). Create a Vercel project from this repo with **Root Directory = `apps/api`**, import `.env.vercel` as its environment variables, and deploy. Vercel builds [`apps/api/Dockerfile`](apps/api/Dockerfile) as described in [`apps/api/vercel.json`](apps/api/vercel.json). Then add its public domain and set **Settings → Functions → Region**, and redeploy.
   For project invitations and password reset links to be emailed, also fill in the `MAIL_` settings in `.env.vercel` from an email service (see [`.env.vercel.example`](apps/api/.env.vercel.example)). Links in emails point at the first address in `FRONTEND_URLS`.
3. **Web on Vercel:** in the `tasklane` project, set **Root Directory = `apps/web`**, add the config variable `NUXT_PUBLIC_API_BASE` = the API's address plus `/api`, set the same function region, and redeploy.

`APP_KEY` must stay the same once users exist: changing it logs everyone out of the admin panel and breaks anything encrypted. Keep a copy in your password manager.

`APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=stderr` and the database session, cache and sync queue drivers are set in the Dockerfile, so they aren't in `.env.vercel`.

### Things to know on Vercel

- **CORS:** the API only answers browsers on the addresses in `FRONTEND_URLS`. Preview deployments of the web app have other addresses, so they can't log in.
- **Previews share the database:** the API's environment variables apply to Production and Preview, so preview deployments of the API use the production database.
- **No persistent disk:** instances start and stop on demand. Store uploads in object storage such as Supabase Storage.
- **No background workers:** there's no always-running queue worker or scheduler; use Vercel Cron to call an endpoint when that's needed.
- **Email:** until the `MAIL_` settings are added, invitations aren't emailed. The Members dialog says so, and the owner can copy each invitation's link and send it themselves. "Forgot password?" needs email to work at all.
- **Cold starts:** the first request after a quiet period is slower.
- **Cost:** check whether containers cost extra on your Vercel plan.

## More

- [Web app README](apps/web/README.md): project structure, theming and design tokens
- [API README](apps/api/README.md): endpoints, configuration and admin panel
