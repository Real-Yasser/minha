# Minha implementation plan

Minha is a bilingual (Arabic/English, RTL/LTR) scholarship directory and application tracker for Palestinian and Gaza students.

## Constraints

- Target host: InfinityFree (free tier). No outbound connections, no email, no cron, no queue worker.
  - No scraping and no external AI APIs. Scholarship data is entered by hand or by admins.
  - Notifications live inside the site. Deadline reminders are computed when a user visits.
- Rule-based eligibility matching, not AI.
- Every scholarship entry needs a source link and a "last verified" date.
- Full test pass (features, roles, AR/EN, security) before every handover or deploy.

## Stack

Laravel 13 (PHP 8.3+), MySQL in production (SQLite locally and in tests), Blade, plain CSS (no build step, so the host needs no Node), PHPUnit.

## Phases

| Phase | Scope | Status |
|---|---|---|
| 1 | Data model, auth, roles (admin/student), AR/EN with RTL, base layout, tests | Done |
| 2 | Scholarship directory with filters (country, level, field, coverage, deadline, nationality/language rules), admin CRUD | Done |
| 3 | Per-user application tracker: status board, document checklist, deadline countdown, in-site notifications | Done |
| 4 | Rule-based eligibility matcher, user-submitted scholarships with admin moderation queue, AR/EN polish | Done |
| 5 | Admin dashboard charts, PDF export of checklist with QR, full expert-style test pass, deploy, README, LinkedIn post | Built, audited, not deployed |

## Phase 1 data model

- `users`: name, email, password, `role` (admin|student), `locale` (ar|en). Role is never mass assignable.
- `scholarships`: bilingual title/provider/description, country, level, field, funding parts `covers_*` (true = covered, false = stated not covered, null = unknown), main deadline, nationality and language rules, `source_url`, `last_verified_at`, `status`, `submitted_by`.
- `scholarship_deadlines`: milestones per scholarship: type, label (AR/EN), date (nullable = unknown), time, IANA time zone, `is_estimated`, `depends_on_id`, note.
- `applications`: user, scholarship, status (planned|preparing|submitted|accepted|rejected), notes. One per user and scholarship.
- `checklist_items`: per-application document checklist.
- `app_notifications`: in-site notifications (bilingual text).

## Testing rule

Each phase ends with: PHPUnit suite green, manual run on a local server in both languages, role checks (guest, student, admin), input validation and security checks, then a review of the Arabic text. Only then is it handed over.
