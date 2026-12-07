# Minha

A bilingual (Arabic/English) scholarship directory and application tracker for Palestinian and Gaza students. Work in progress. See [docs/PLAN.md](docs/PLAN.md).

## Status

Phase 1 done: data model, registration and login, admin and student roles, AR/EN with RTL, tests.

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
