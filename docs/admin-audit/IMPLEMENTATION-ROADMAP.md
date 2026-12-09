# Implementation Roadmap

Nothing below starts before written approval. Each phase ends with tests green, screenshots reviewed and a commit, and is pushed only when the user asks. The user runs migrations on the server.

## Phase 0: Backup and safety net (Stage 8)

| Step | Detail | DB change |
|---|---|---|
| 0.1 | Local full dump + row counts + **restore test** into a scratch schema; diff counts (DATA-PROTECTION-PLAN.md §2) | none on real data |
| 0.2 | `git tag pre-admin-redesign` | — |
| 0.3 | Test database `purebasic_test` + `phpunit.xml` override + guard (TESTING-STRATEGY.md §2) | separate schema |
| 0.4 | Route-security test (every `/admin` route as a guest) to record the current failures | — |

## Phase 1: P0 security (small, high value; about 1–2 days)

| # | Item | Findings | Files | DB | Data-loss risk |
|---|---|---|---|---|---|
| 1.1 | All `/admin` routes in one `['auth','admin']` group; remove `/adminOtp` | S1 | `routes/web.php`, `Kernel.php`, `AdminMiddleware` | additive `users.role` (default `super_admin` for the 2 rows) | none |
| 1.2 | Remove the OTP column and dashboard OTP | S4 | `AdminController@index`, `admin/index`, `student_info/all` | none | none |
| 1.3 | State-changing GET routes → POST/DELETE + CSRF + confirm; `same_site=lax` | S8, S9 | `routes/web.php`, ≈ 20 list views, `config/session.php` | none | none |
| 1.4 | Shared upload helper; block PHP in upload folders | S10 | admin controllers, `public/uploads/.htaccess` | none | none |
| 1.5 | *(needs approval: outside admin)* bKash server-side amount + replay protection | S2, S3 | `BkashController`, `membership.blade.php`, `case_subscription.blade.php` | additive unique column for trxID | none |
| 1.6 | *(needs approval: outside admin)* profile update ownership + upload validation | S5 | `StudentController@profile_update` | none | none |
| 1.7 | *(owner action)* remove SQL dump from repo/history; rotate keys | S6, S12 | git, `.env` | none | none |

## Phase 2: Correctness (P1; about 2–3 days)

| # | Item | Findings | DB |
|---|---|---|---|
| 2.1 | `EnrolmentService` + `PaymentService`: one approve/reject/renew path, transactions, `lockForUpdate`, latest-row selection | F1–F5, S13, S14, S16 | none |
| 2.2 | Replace `Session::flush` misuse; remove `dd()`; add missing methods; fix broken edits (gallery, batch category, option list) | F6, F9, F19, F21, F23 | none |
| 2.3 | Archive instead of hard delete for batches, students, payments, exams | F7, F8 | additive `archived_at` where missing |
| 2.4 | `admin_activity_log` + logger on every state change | S15 | additive table |
| 2.5 | Index migration (additive, off-peak) | PF4 | additive indexes |

## Phase 3: Shell and design system (about 2 days)

| # | Item |
|---|---|
| 3.1 | `admin.css` tokens, new layout shell (navy sidebar grouped, top bar, global search, user menu), `--cms-*` aliased |
| 3.2 | Components: page header, filter bar, table, chip, KPI, empty state, confirm, toast, drawer |
| 3.3 | Global DataTables restyle as an interim step for untouched screens |
| 3.4 | Screenshot QA at 1440 / 1024 / 390 |

## Phase 4: Screens, in order of daily use (about 5–7 days)

1. Dashboard (ADMIN-DASHBOARD-DESIGN.md)
2. Enrolments (server pagination, pending first, bulk approve with confirm, export)
3. Payments + renewals history
4. Students list + student drawer (merges six pages)
5. Batches / packages / durations (tabs, validation, archive, root-batch dropdown)
6. Lectures, subjects, chapters
7. Exams, question bank, results
8. Website group (notices, banners, gallery, books, downloads, help): shell + components
9. Admin users + roles + activity log screen
10. Reports (summary, analytics): pagination and scope limits

## Phase 5: Clean-up and P2/P3 (about 2 days)

* Retire duplicate or dead modules the owner agreed to retire (redirects kept).
* Remove ≈ 17 unrouted controllers and ≈ 48 unused views.
* Load per-page libraries only where used (PF8).
* "Data health" read-only page (DATA-INTEGRITY-REPORT.md §5 item 4).
* Optional data fixes (zero dates, the 2 `fild_7` rows), each with a dry-run and backup, only on approval.

## Priority summary

| Priority | Count | Examples |
|---|---|---|
| P0 | 6 | unauthenticated admin routes, bKash amount tampering, bKash replay, OTP exposure, profile-upload RCE, SQL dump in git |
| P1 | ≈ 20 | no roles, GET state changes, uploads, md5 passwords, assignment bug, money overwrite, duplicate approval paths, session flush logout, hard deletes, N+1 lists, missing indexes |
| P2 | ≈ 25 | XSS in raw HTML fields, broken edits, flashes, overflow, validation gaps, per-page libraries |
| P3 | ≈ 10 | dead code, sidebar details, logout modal, CSV formula escaping |

Estimates are working days for one developer on the local copy; the user's server deployment is separate.
