# Tasklane API

Laravel 13 API for the Tasklane web app, with Sanctum token auth and a Filament 5 admin panel. See the [root README](../../README.md) for running it locally (Docker Compose) and deploying it (Vercel + Supabase).

## Endpoints

All under `/api`. Every route except register and login needs an `Authorization: Bearer <token>` header. In the Who column, "member" and "owner" mean of that project; "editor" is anyone on it except viewers, and admins (`is_admin`) can do everything.

| Method and path | Who | Returns |
| --- | --- | --- |
| `POST /auth/register` (name, email, password, password_confirmation) | – | `201 { token, user }` |
| `POST /auth/login` (email, password) | – | `{ token, user }`, or `422 { message, errors }` |
| `POST /auth/accept-invitation` (token, email, name, password, password_confirmation) | – | `{ token, user }`: someone an admin invited joins and is logged in; `422` with `errors.token` for a bad, used or expired link (14 days) |
| `POST /auth/forgot-password` (email) | – | `{ message }`, the same whether or not the account exists; emails a link to the web app's `/reset-password` (60 minutes, works once). Limited to 5 a minute |
| `POST /auth/reset-password` (token, email, password, password_confirmation) | – | `{ message }`, and logs the account out everywhere; `422` with `errors.token` for a bad, used or expired link |
| `GET /auth/me` | ✓ | `{ id, name, email, role }` |
| `POST /auth/logout` | ✓ | `204`, revokes the current token |
| `PATCH /account/profile` (name, email, current_password) | ✓ | The updated user. Changing the email needs `current_password`. Limited to 10 tries a minute |
| `PUT /account/password` (current_password, password, password_confirmation) | ✓ | `{ logged_out }`: every other session is logged out. Limited to 10 tries a minute |
| `GET /account/sessions` | ✓ | Where the user is logged in (one per token), this one first: `id`, `device` (such as "Chrome on Windows", from the browser at login), `created_at`, `last_used_at`, `current` |
| `DELETE /account/sessions/{id}` | ✓ | `204`, logs out another session; `404` for the current one (log out instead) or anyone else's |
| `DELETE /account/sessions` | ✓ | `{ logged_out }`, logs out every other session |
| `DELETE /account` (password) | ✓ | `204`. Deletes the user, their tokens and the projects only they are on; their tasks elsewhere become unassigned. Refused while they own a project others are on, or if they're the only admin. Limited to 10 tries a minute |
| `GET /dashboard/stats` | ✓ | Counts for the user's projects: active projects, task counts and percentages by status, open and critical bugs, velocity and its change, the next three deadlines |
| `GET /dashboard/activity` | ✓ | The latest 12 activity log entries from the user's projects, newest first (shape below) |
| `GET /reports?days=7\|30\|84&project=` | ✓ | Numbers for the Reports page over the user's projects (or one; `404` if it isn't theirs) and the period ending today (default 30 days): `summary` (completed and created, with the previous period's, plus open, overdue, unassigned and the median days from creation to done), `flow` (created and completed per day, or per week for 84 days), `open_by_status`, `open_by_priority`, `people` and `by_project` |
| `GET /notifications` | ✓ | `{ data, unread }`: the user's latest 30 notifications, newest first, from projects they're still on, and how many are unread in all. Each has `id`, `type` (`task.assigned`, `task.commented`, `task.finished`, `project.added`), `read`, `created_at`, `actor`, `project` and `task`. Nobody is notified about their own actions; read ones are removed after 60 days |
| `POST /notifications/{id}/read` | own | `204`, marks it as read |
| `POST /notifications/read-all` (up_to) | ✓ | `204`, marks everything up to that id as read |
| `GET /users` | admin | `{ users, projects }`: everyone, A–Z, with `role` (`admin`, `member`), `status` (`active`, `invited`, `deactivated`), `last_active_at` and all their `projects`, and the projects people can be added to |
| `POST /users` (email, role) | admin | `201 { user, emailed }`: invites someone. Their account exists from now on, so they can be put on projects; they can't log in until they accept. If the email didn't go, `url` is their link. Limited to 20 emails a minute, with the next two |
| `POST /users/{id}/invitation` | admin | Sends the invitation again with a new link; the old one stops working |
| `POST /users/{id}/password-reset` | admin | `{ emailed }`: emails them a link to choose a new password |
| `DELETE /users/{id}/invitation` | admin | `204`, cancels an invitation nobody has accepted |
| `PATCH /users/{id}` (role?, active?, customers?) | admin | The updated user. `customers` is what they can do on the Customers page: `none` (default), `view` or `edit`; admins can always edit. `active: false` logs them out everywhere and keeps their work. Refused for yourself and the last admin |
| `GET /users/{id}/changes` | admin | The latest 20 changes to their access and who made them |
| `GET /team` | ✓ | Everyone the user shares a project with (including the user, `is_me`), A–Z, each with the shared `projects` (and their role there) and `open_tasks`, `overdue_tasks` and `done_recently` (last 14 days), counted only in shared projects |
| `GET /team/{userId}/tasks` | teammate | That person's open tasks in the projects you share, soonest due first; `404` for anyone you don't share a project with |
| `GET /tasks/my?status=open\|done` | ✓ | Tasks assigned to the user in their projects. `open` (default): not done, soonest due first, undated last, up to 200. `done`: most recently completed first, up to 100. Each has `code`, `title`, `type`, `status`, `priority`, `due_date` (display text), `due_on` (`YYYY-MM-DD`), `completed_at`, `project`, `assignee` |
| `GET /tasks/my?from=&to=` (`YYYY-MM-DD`) | ✓ | For the calendar: the user's open **and** done tasks due in that range (up to 62 days), by due date, up to 500 |
| `GET /tasks/my/counts` | ✓ | `{ open, overdue, done }` for those tasks |
| `POST /projects/{id}/tasks` (title, description?, type?, status?, priority?, assignee_id?, due_date?, story_points?, label_ids?) | editor | `201`, the new task at the bottom of its column; the user is its reporter. The assignee must be on the project; `label_ids` must be the project's own labels, up to 10 |
| `GET /tasks/{id}` | member | The task, with `description`, `reporter`, `attachments`, `comments_count` and `can` (`update`, `delete`). Board and My tasks lists give `attachments_count` and `comments_count` |
| `PATCH /tasks/{id}` (any of the fields above) | editor | The updated task. Setting `done` stamps `completed_at`; moving it back clears it. A new status puts it at the bottom of that column. `label_ids` replaces the task's labels. Tasks in lists and in full include `labels` (`id`, `name`, `color`) and `checklist_total`/`checklist_done`; a single task also has its `checklist` |
| `POST /tasks/{id}/checklist` (body) | editor | `201`, the new step at the end of the task's checklist: `id`, `body`, `done`. Up to 300 characters and 50 steps a task |
| `PATCH /checklist-items/{id}` (body?, done?) | editor | The step, renamed or ticked. Ticking the last open step records `task.checklist_completed` |
| `PUT /tasks/{id}/checklist/order` (ids) | editor | The steps in their new order; `ids` must list every step of the task |
| `DELETE /checklist-items/{id}` | editor | `204` |
| `GET /projects/{id}/labels` | member | The project's labels, A–Z: `id`, `name`, `color` |
| `POST /projects/{id}/labels` (name, color) | editor | `201`, the label. Names are up to 30 characters and unique in the project whatever their case; colors are `gray`, `red`, `orange`, `amber`, `green`, `teal`, `blue`, `violet`, `pink`. Up to 50 per project. Limited to 30 a minute |
| `PATCH /labels/{id}` (name?, color?) | editor | The label, renamed or recolored for every task |
| `DELETE /labels/{id}` | project owner | `204`; the label comes off every task |
| `DELETE /tasks/{id}` | reporter or project owner | `204` |
| `POST /tasks/{id}/move` (status, position) | editor | Drag and drop: puts the task at `position` (0 = top) in the `status` column and renumbers that column |
| `POST /tasks/{id}/attachments` (file, for_comment?, multipart) | editor | `201`, the file: `id`, `name`, `mime`, `size`, `is_image`, `url`, `download_url`, `user`, `created_at`, `can.delete`. Images (PNG, JPEG, WebP, GIF), PDF, Word, Excel, PowerPoint, text and CSV, up to 4 MB (Vercel caps a request at about 4.5 MB; the web app shrinks bigger photos first), 20 per task. With `for_comment` it isn't added to the task but waits for a comment to name it, for an hour. The content and the name must both be an allowed type. Limited to 30 a minute |
| `DELETE /attachments/{id}` | uploader or project owner | `204`, removes the file |
| `GET /tasks/{id}/comments` | member | The task's comments, oldest first: `id`, `body` (plain text, empty when it's only files), `attachments` (as on a task), `user` (`null` once they deleted their account), `created_at`, `edited_at`, `can` (`update`, `delete`). Lists of tasks give `comments_count` |
| `POST /tasks/{id}/comments` (body, attachment_ids?) | editor | `201`, the comment. Up to 5,000 characters, trimmed. `attachment_ids` are up to 5 files you uploaded with `for_comment`; with files, `body` can be empty. Limited to 30 a minute |
| `PATCH /comments/{id}` (body, attachment_ids?) | author | The comment. `attachment_ids` are the files to keep; the others are removed. `edited_at` is set when something changed |
| `DELETE /comments/{id}` | author or project owner | `204`, with its files |
| `GET /attachments/{id}?expires=&signature=` | signed link | The file. The `url` and `download_url` above are signed links that work without a token (so they can go in `<img src>`) for 1–2 hours. Images open in the browser; everything else, and `download_url`, downloads. Sent with `nosniff` and a sandboxing CSP |
| `GET /customers` | customers: view | Every customer, A–Z: `client_name`, `company_name`, `product`, `line_of_business`, `address`, `tin`, `contact_person`, `contact_number`, `contact_email`, `acquired_on`, `bcs_expires_on`, `files_count` |
| `POST /customers`, `PATCH /customers/{id}` (any of those) | customers: edit | The customer. Only `client_name` is required |
| `GET /customers/{id}` | customers: view | One customer, with `files` (as on a task), `created_by` and `created_at` |
| `DELETE /customers/{id}` | admin | `204`; its files are deleted too |
| `POST /customers/{id}/files` (file, multipart) | customers: edit | `201`, the file. The same types and size as task files, 20 per customer. Limited to 30 a minute |
| `DELETE /customer-files/{id}` | customers: edit | `204`, removes the file |
| `GET /customer-files/{id}?expires=&signature=` | signed link | The file, as for `/attachments/{id}` |
| `GET /projects` | ✓ | Projects the user is a member of, active first, each with `owner`, `members`, `tasks_total`, `tasks_done`, `progress` and `can` (`update`, `delete`) |
| `POST /projects` (name, key?, description?, start_date?, due_date?) | ✓ | `201`, the new project; the user becomes its owner. Without a key, one is made from the name's initials (`Mobile App` → `MA`, then `MA2`…) |
| `GET /projects/{id}` | member | The project, same shape as in the list |
| `PATCH /projects/{id}` (any of the above, plus status) | owner | The updated project |
| `DELETE /projects/{id}` | owner | `204`; its tasks are deleted too |
| `GET /projects/{id}/tasks` | member | The project's tasks in board order: to do, in progress, review, done |
| `GET /projects/{id}/activity?before=` | member | `{ data, has_more }`: 25 entries, newest first; `before` (an entry id) gives the next page |
| `POST /projects/{id}/members` (email, role?) | owner | `201`, the project with its members (and, for the owner, its pending `invitations` with their links). Someone with an account joins straight away (`added`); anyone else is emailed an invitation (`invited`: `email`, `emailed`, false when it couldn't be sent). Adding someone twice gives a `422` saying so. Limited to 30 tries a minute `role` is `member` (default) or `viewer` |
| `PATCH /projects/{id}/members/{userId}` (role) | owner | Makes them a `member` or `viewer`: the project, plus `unassigned`, how many open tasks a new viewer gave up |
| `DELETE /projects/{id}/members/{userId}` | owner, or the member themselves (leaving) | The project, or `204` when you left it. Their tasks in the project become unassigned. The owner can't be removed |
| `POST /projects/{id}/invitations/{invitationId}/resend` | owner | Emails it again with a new link (the old one stops working) and a new 14-day expiry. Returns the project plus `invited`. Limited to 10 tries a minute |
| `DELETE /projects/{id}/invitations/{invitationId}` | owner | Cancels it; returns the project |
| `GET /invitations/{token}` | anyone with the link | `email`, `project` (`name`, `key`), `invited_by`, `expires_at`, `expired` and `has_account`, for the invitation page; `404` if it was used, cancelled or replaced |
| `POST /invitations/{token}/accept` | ✓, as the invited email | Joins the project and uses up the invitation: `{ project_id }`. `403` for another account, `410` once expired |

Register and login are rate-limited to 10 requests a minute. Emails are stored lowercased. The dashboard only counts projects the user is a member of.

**Velocity** is the story points of tasks completed in the last 14 days; `velocity_change` compares it with the 14 days before, in percent (`null` when there's nothing to compare). **Critical bugs** are open bugs with priority `urgent`. Deadlines show `HIGH` for urgent and high priority, `MED` for medium, `LOW` for low.

## Data model

| Table | Columns that matter |
| --- | --- |
| `projects` | `name`, `key` (unique, uppercase, e.g. `TL`), `description`, `status` (active, on_hold, completed, archived), `owner_id`, `start_date`, `due_date`, `task_counter` |
| `access_changes` | Who changed whose access, and how: `user_id`, `actor_id`, `type`, `properties` (see `AccessChange`) |
| `customers`, `customer_files` | The company's customers and the files kept with them. Not tied to projects: `users.customer_access` (`view`, `edit` or empty) says who sees them |
| `project_user` | Members: `project_id`, `user_id`, `role` (`owner`, `member` or `viewer`; viewers see everything and change nothing). The owner is added automatically. |
| `tasks` | `project_id`, `number`, `title`, `description`, `type` (task, bug, feature), `status` (todo, in_progress, review, done), `priority` (low, medium, high, urgent), `story_points`, `assignee_id`, `reporter_id`, `due_date`, `completed_at`, `position` |

- A task's **code** is the project key plus its number, e.g. `TL-12`. Numbers are per project, handed out atomically from `projects.task_counter`, and never reused after a delete.
- `completed_at` is set when a task moves to `done` and cleared when it moves out, so velocity uses real completion times.
- Deleting a project deletes its tasks and memberships. Deleting a user unassigns their tasks rather than deleting them.
- The allowed values live in PHP enums in [`app/Enums`](app/Enums), which also give the admin panel its labels and colours.

**Demo data:** with `APP_ENV=local`, `php artisan db:seed` also adds three sample projects with tasks across the board and three sample teammates, and adds every existing user to those projects. It's skipped if the `TL` project already exists. To start over: `php artisan migrate:fresh --seed`.

Code: [`routes/api.php`](routes/api.php), [`app/Http/Controllers/Api`](app/Http/Controllers/Api), [`app/Http/Requests/Auth`](app/Http/Requests/Auth), [`app/Http/Resources/UserResource.php`](app/Http/Resources/UserResource.php).

## Admin panel

Filament at `/admin`. Only users with `is_admin` can sign in (`User::canAccessPanel()`); others get a 403. Sign-up through the API never creates admins. `php artisan db:seed` creates or updates the admin from `ADMIN_EMAIL` / `ADMIN_PASSWORD` and skips it when they aren't set.

Resources live in [`app/Filament/Resources`](app/Filament/Resources): Users, Projects (with members and a Tasks tab) and Tasks (with filters by project, status, type, priority and assignee).

## Configuration

Besides Laravel's usual variables (see [`.env.example`](.env.example)):

| Variable | Purpose |
| --- | --- |
| `DB_URL` / `DB_HOST`… | Postgres connection. Production uses Supabase's pooler URL with `sslmode=require`. |
| `DB_EMULATE_PREPARES` | `true` with Supabase's transaction pooler (port 6543), which can't keep prepared statements |
| `FRONTEND_URLS` | Comma-separated origins allowed by CORS (the web app) |
| `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Admin user for the seeder |
| `ATTACHMENTS_DISK` | Where task files are kept: `local` (default, `storage/app/private/attachments`) or `s3`. Production uses `s3` with Supabase Storage, because a Vercel container's disk doesn't last |
| `ATTACHMENTS_S3_KEY`, `ATTACHMENTS_S3_SECRET`, `ATTACHMENTS_S3_REGION`, `ATTACHMENTS_S3_BUCKET`, `ATTACHMENTS_S3_ENDPOINT` | With `s3`: from Supabase → Storage → S3 Connection. The bucket must be private: files are only reached through the API's signed links |

Proxies are trusted (`bootstrap/app.php`) because Vercel terminates HTTPS in front of the container.

For production there are two more local settings files, `.env.supabase` (artisan commands against Supabase) and `.env.vercel` (the Vercel project's variables), each with an `.example` template here. See [Deploying](../../README.md#deploying-vercel--supabase) in the root README.

## Row Level Security

Supabase exposes every table in the `public` schema through its REST API, readable with the public anon key unless Row Level Security (RLS) is on. After every migration run, `AppServiceProvider` turns RLS on for any `public` table that doesn't have it, so new tables are covered automatically. Laravel connects as the tables' owner, which bypasses RLS, so the app itself is unaffected. This only runs on Postgres; the tests use SQLite.

## Tests

```bash
docker compose exec api php artisan test
```

Feature tests cover registration, login, `me`, logout, task numbering and completion, the dashboard numbers, the projects, members, team, reports and tasks APIs and who may use them, and admin panel access.

## Docker images

[`Dockerfile`](Dockerfile) has two targets:

- `dev`: used by `compose.yaml`; the code is mounted and served with `php artisan serve`.
- `prod` (the default, used by Vercel): installs dependencies without dev packages, publishes Filament's assets, caches routes, views and events (not config, so environment variables are read at runtime) and serves with FrankenPHP on `$PORT`.

## Activity log

The API records what happens in each project in the `activities` table, where the change is made (in the controllers, so each entry knows who made it). Seeders and the admin panel don't add entries. Each entry looks like:

```json
{
  "id": 41,
  "type": "task.status_changed",
  "created_at": "2026-12-15T10:42:00+00:00",
  "user": { "id": 1, "name": "Tasklane Admin" },
  "project": { "id": 2, "name": "Mobile App", "key": "MOB" },
  "task": { "id": 12, "code": "MOB-12", "title": "Fix login redirect loop" },
  "details": { "from": "todo", "to": "done", "from_label": "To do", "to_label": "Done" }
}
```

`user` is null once that account is deleted, and `task.id` once the task is; the task's code and title are kept as they were. The types are listed in [`app/Models/Activity.php`](app/Models/Activity.php); the web app turns them into sentences in `apps/web/app/utils/activity.ts`. Deleting a project deletes its entries.
