# Habit+ API

Laravel 13, Sanctum and PostgreSQL serve the sibling Flutter app. No frontend build is required.

## Local development

Run `./dev` in this directory. On this Mac it starts the private PostgreSQL 17 cluster if necessary and serves the API on `http://127.0.0.1:8000/api/v1`. Check `/up` for health. Ctrl+C stops the API. Stop the project database separately with `/Library/PostgreSQL/17/bin/pg_ctl -D "$PWD/.local/pgdata" stop`.

The local database is `habit_tracker` on `127.0.0.1:55432`. The application role is `habit_api`. Its generated password is in the ignored `.env` file. Keep `.env` and `.local/` private. The data directory belongs to this installation and should stay in place. The database on 5432 is independent.

For a fresh checkout, run `composer install`, copy `.env.example` to `.env`, and run `php artisan key:generate`. Configure DB_* for your own PostgreSQL role and empty database, run `php artisan migrate`, then `php artisan serve`. Use HTTPS outside local development.

## Admin dashboard

Open [Habit+ Admin](http://127.0.0.1:8000/admin) after starting the server. The owner login for this Mac is in the private file `.local/admin-login.txt`. Change the initial password in Settings. For a new local installation, `php artisan db:seed --class=AdministratorSeeder` creates an owner and prints the generated login only if no administrator exists. Mobile accounts cannot sign in to the dashboard.

[Sample preview](http://127.0.0.1:8000/admin?preview=1) displays the design figures after sign-in. The regular workspace uses PostgreSQL. Adding a user creates a real mobile account, including from the preview. A member can refresh in Profile to load habits assigned by an administrator. Deactivating a member revokes their tokens. Deactivating a habit hides it without deleting history.

The dashboard uses seven calendar days in the administrator's time zone. The average streak uses each member’s best current streak, with zero for members without active habits. Monthly signup buckets cover days 1–7, 8–14, 15–21 and the rest of the month. Reports store daily totals for the selected period when generated. Activity logs record app and admin events, separate from Laravel's diagnostic log.

The owner can create one-hour invitation links, clear activity logs and revoke mobile sessions. Password recovery uses Laravel’s configured mailer, which logs messages to `storage/logs/laravel.log` on this machine. Keep this log private. Notification preferences filter the in-dashboard bell.

## Requests

Send JSON with `Accept: application/json`. Registration takes `email`, `password`, `password_confirmation` and optionally `name`. Login takes email and password. Both return a token. Send it as `Authorization: Bearer <token>` for the other routes.

| Method | Path under /api/v1 | Result |
| --- | --- | --- |
| POST | /register or /login | Issue a token |
| POST | /logout | Revoke the current token |
| GET, PATCH | /me | Read or change name, PNG thumbnail and preferences |
| DELETE | /me | Remove account, tokens and associated data |
| GET, POST | /habits | List or create habits |
| GET, PATCH, DELETE | /habits/{id} | Read, update or remove an owned habit |
| PUT, DELETE | /habits/{id}/completions/{YYYY-MM-DD} | Mark or unmark a scheduled day |
| GET | /statistics?today=YYYY-MM-DD | Seven days of counts and current streaks |

A sample habit creation body follows.

```json
{"name":"Read","color":4294565285,"days":[1,3,5],"created":"2026-01-05","reminder":480,"category":"Learning","icon":5,"note":"One chapter"}
```

Days use Monday = 1 through Sunday = 7. Reminder values are minutes after local midnight. Dates are calendar days, without a time zone conversion. Habit responses use a `data` envelope and include the ID and an array of completed dates. Schedule edits apply starting on the current local day. A PATCH can include the device’s `utc_offset` in minutes, defaulting to Phnom Penh (+420). Each entry in `schedule_history` records the old weekdays up to its exclusive `until` date. Earlier check-ins count even when the original schedule is unavailable. Settings are nested under `settings` and accept partial updates.

## Checks

Run `php artisan test` for in-memory SQLite tests. On this Mac `DB_CONNECTION=pgsql DB_DATABASE=habit_tracker_test vendor/bin/phpunit` runs the same tests on the separate, disposable PostgreSQL test database. Test migrations reset the selected test database.

## Pull requests

Push changes to a branch and open a pull request targeting `main`. One eligible reviewer other than the pull request author must approve before the pull request can be merged. Run the checks above as appropriate.
