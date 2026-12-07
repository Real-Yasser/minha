# Minha

A bilingual (Arabic/English) scholarship directory and application tracker for Palestinian and Gaza students. Work in progress. See [docs/PLAN.md](docs/PLAN.md).

## Status

Phase 1 done: data model, registration and login, admin and student roles, AR/EN with RTL, tests.
Phase 2 done: public scholarship directory with filters (search, country, level, coverage, open deadlines), detail pages with source link and last-verified date, admin CRUD and approve/reject, 4 hand-verified seed entries. Funding parts are true/false/unknown (unknown is never shown as "no") and each listing has dated milestones (type, time zone, estimated flag, dependency).
Phase 3 done: students track scholarships, status board, per-application document checklist, deadline countdown, in-site deadline reminders (created on visit, no cron needed).

Phase 4 done: rule-based eligibility matcher (profile + structured rules; unknown stays unknown and is shown as "check"), student submissions with admin moderation and notifications, Arabic country names.

## Stack

Laravel 13, PHP 8.3+, MySQL (SQLite for local dev and tests), Blade, plain CSS.

## Run locally

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed   # prints generated passwords for the demo admin and student
php artisan serve
```

To choose the seeded passwords yourself, set `MINHA_ADMIN_PASSWORD` and `MINHA_DEMO_PASSWORD` in `.env` before seeding.

## Tests

```bash
php artisan test
```

## Security notes

- Role is set by the server only, never from form input.
- Login attempts are rate limited.
- No credentials are stored in the repo.

## Deploy checklist (not deployed yet)

- `APP_ENV=production`, `APP_DEBUG=false`, set `APP_URL` to the https address, generate `APP_KEY`.
- `SESSION_SECURE_COOKIE=true` (needs HTTPS). HSTS is sent automatically on https requests.
- Set `MINHA_ADMIN_PASSWORD` before the first seed, then change it.
- Run migrations, `php artisan config:cache route:cache view:cache`.
- Point the web root at `public/`. Confirm `/.env` and `/composer.json` return 404.
- Free host limits: no cron, no mail, no outbound calls. Reminders are created on visit. There is no password reset by email.

## Tests

- `php artisan test` runs on in-memory SQLite.
- `php artisan test -c phpunit.mysql.xml` runs the same suite on a MySQL-family server (host 127.0.0.1, port 3307, database `minha_test`, user `root`, no password). It passed on MariaDB 10.11 with all 15 tables created from the migrations.

## Admin: reset a student password

No email on the free host, so an admin sets it: Admin, Students, type a new password (or leave blank to generate one, shown once). Sessions of that student are revoked. Admin accounts cannot be reset this way. Students can change their own password at `/password`.
