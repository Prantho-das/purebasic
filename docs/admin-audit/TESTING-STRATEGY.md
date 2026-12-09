# Testing Strategy — Admin Panel

## 1. Current state

* `tests/Feature` and `tests/Unit` hold only the Laravel defaults. **There are no real tests.**
* `phpunit.xml` sets `APP_ENV=testing` but **does not override `DB_CONNECTION` / `DB_DATABASE`**. Running `phpunit` today would use the database in `.env`, the live one on the server. **No test may run until this is fixed** (step 0 below).
* PHPUnit 7, Laravel 5.7, PHP 7.4. No Dusk.
* Only 15 migrations exist for ≈ 60 tables. The schema was imported from SQL, so `migrate` cannot build a test database from scratch.

## 2. Step 0 — a safe test database (prerequisite for everything)

1. Create a separate MySQL schema `purebasic_test` (local only, never on the server).
2. Load it from a **schema-only** dump (`mysqldump --no-data`) of the local copy, plus the 15 migrations' tables.
3. In `phpunit.xml`, set `DB_DATABASE=purebasic_test` and add a guard in `tests/TestCase.php` that aborts if the connected database name is not `purebasic_test`.
4. Tests use `DatabaseTransactions` (roll back after each test); factories create only the rows a test needs.

## 3. Layers

| Layer | What | Tool |
|---|---|---|
| **Route security** | Every route under `/admin/*` and every admin controller action: a guest gets a redirect to login (302) or 401, never 200 or a state change. Generated from `Route::getRoutes()` so new routes are covered automatically. | PHPUnit feature test |
| **Authorisation** | Logged-in non-admin cannot reach admin routes (after RBAC lands). | PHPUnit |
| **Destructive actions** | Delete / approve / reject / bulk endpoints: reject GET, require CSRF, require confirmation param, write an audit-log row. | PHPUnit |
| **Business rules** | Enrolment status transitions (0→1, 0→2, 1 renewal, 2 stays blocked), payment approval picks the latest row, subscription expiry, duplicate prevention. | PHPUnit |
| **Dashboard numbers** | Fixture with known rows → each KPI equals the expected value and equals the linked list's count. | PHPUnit |
| **Views render** | Each admin GET page renders 200 for an admin with an empty and a populated fixture (no PHP notices, no `Undefined variable`). | PHPUnit |
| **Visual QA** | Screenshots of each redesigned screen at 1440 / 1024 / 390 px, reviewed by eye before commit. | Headless Edge (already used in this project) |
| **Accessibility** | Keyboard path through sidebar, table, dialog; focus visible; labels present; contrast spot-check. | Manual checklist + axe in browser |
| **Regression (student side)** | Student login, OTP, enrol, class pages still work. Admin changes must not touch them; a smoke test proves it. | PHPUnit + manual |

## 4. Per-change checklist (used in Stage 10)

1. Tests for the change written first and failing for the right reason.
2. Full suite green on `purebasic_test`.
3. Screenshots at three widths reviewed.
4. `git diff` reviewed: no migrations that drop/alter existing columns, no seeders touching existing rows.
5. Manual check on the local copy of the real data (read-only screens) before the user deploys.

## 5. What will not be tested automatically

* Payment gateway callbacks against the real provider (manual, sandbox only).
* SMS/OTP delivery (mail/SMS drivers stubbed).
* Production performance (measured with `EXPLAIN` and timings on the local copy instead).
