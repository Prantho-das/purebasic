# Changelog — Admin Audit & Redesign

## 2026-12-09: Audit (Stages 1–7, read-only)

* Added the `docs/admin-audit/` documentation set (16 files).
* **No application code, database structure, records or uploaded files were changed.**
* Read-only activity during the audit:
  * SELECT/SHOW/EXPLAIN queries on the local database copy.
  * GET requests to admin list pages on a local test server, logged in through a temporary session helper (`public/_tmpcheck/adm.php`). The helper was deleted after use.
  * Screenshots kept outside the repository.
* No destructive route was requested.

## 2026-12-09: Phase 0 (safety net)

* **Backup (local copy):** `backups/admin-redesign/2026-12-09/purebasic-full.sql` (83 MB, 59 tables; git-ignored).
  * The two views are not in the dump. `mobile` (references a definer that doesn't exist) and `sub_summary_info` (a placeholder) make `mysqldump` stop, so their definitions are saved separately in `views.txt`.
  * **Restore verified:** loaded into a scratch schema. Row counts are identical in all 59 tables, and `CHECKSUM TABLE` matches on students, batch_students, paidmembers, batch_subscription_history, memberships, batchpackages, batch_duration, users, lecture_sheets and modeltest_answers. The scratch schema was then dropped.
  * A file list of `public/contents`, `public/uploads` and `storage/app/public` (5 713 files) is saved as `files-before.txt`.
* **Code rollback point:** git tag `pre-admin-redesign` (commit a0c3b51).
* **Tests can no longer touch real data:**
  * `phpunit.xml` forces `DB_DATABASE=purebasic_test`.
  * `tests/TestCase.php` aborts if connected to any other database.
  * The test schema is built from `database/testing-schema.sql` (structure only, no rows).
* **Baseline:** the route-security test recorded 23 admin routes that answered guests (S1).

## 2026-12-09: Phase 1 (P0/P1 admin security)

| Item | Change | Files | DB impact | Rollback |
|---|---|---|---|---|
| 1.1 | Every admin route now requires a signed-in admin. All legacy admin routes are in one `['auth','admin']` group, and the CMS groups use `['auth','admin']`. New `admin` middleware: `users.role` must be `super_admin` or `staff`; while the role column doesn't exist yet, existing accounts count as `super_admin`, so nobody is locked out. Admin login now lands on `/admin` instead of the public site. | `routes/web.php`, `app/Http/Kernel.php`, `app/Http/Middleware/AdminMiddleware.php`, `Auth/LoginController.php` | new migration `2026_12_10_000001_add_role_to_users_table` (adds `users.role`, default `super_admin`; **additive**, not yet run) | revert commit; `migrate:rollback --step=1` drops only the new column |
| 1.2 | The OTP column is removed from the student list. **Deviation from the plan:** the dashboard line and `/adminOtp` show the login code of student 3074, which looks like the office's test account (name "123"). Both are kept but are now admin-only and labelled "Test student login code", so staff can still preview the student area. Delete them if not needed. | `admin/student_info/all.blade.php`, `admin/index.blade.php`, `routes/web.php` | none | revert |
| 1.3 | 31 state-changing admin routes (deletes, approve/reject, activate/deactivate, OTP on/off, user delete, `updateBulkStudentID`) now accept **POST only**. Their links carry `data-post` (+ `data-confirm` text); a small script in the admin layout sends them as a POST form with the CSRF token after confirmation. Session cookie `same_site` is now `lax`. | `routes/web.php`, `layouts/admin.blade.php`, 25 admin list views, `config/session.php` | none | revert |
| 1.4 | New `App\Support\SafeUpload`: detects the file type from its content, allows only images (and video/PDF where needed), stores with a random name and the detected extension. Used in every routed admin upload (batch package, book, lecture image/video/PDF, mentor, notice, reviews, paid member, admin user, downloads; banner and gallery keep their image re-encoding but take the extension from the content). `.htaccess` in `public/uploads` and `storage/app/public` refuses to serve or run scripts (tested on Apache 2.4: images 200, `.php` and `.phtml` 403). | `app/Support/SafeUpload.php`, 10 controllers, 2 `.htaccess` | none | revert; remove the two `.htaccess` files |

**Tests (all on `purebasic_test`):** 13 tests, 23 assertions, all passing.
* Every admin route turns guests away.
* An admin without a role column still gets in; an unknown role gets 403.
* All 31 routes refuse GET (405); a converted action works as POST.
* Uploads: PHP named `.jpg` is refused, a GIF/PHP polyglot is stored as `.gif`, PDF only accepts PDF, folder guards are present.

**Manual checks:**
* The edited admin pages render (200) against the local copy.
* In Edge, a marked link submits POST with the token, and a cancelled inline confirm sends nothing.

**Found, not caused by these changes:** the Gallery page (`/admin/all/photos`) returns 500 because its table `notics` doesn't exist. Added to the Phase 2 fix list.

**Not done (waiting for owner decisions):** 1.5 bKash, 1.6 student profile upload, 1.7 SQL dump removal and key rotation.

## Pending approval

* Phase 0–5 items in IMPLEMENTATION-ROADMAP.md.
* Owner decisions in ADMIN-REDESIGN-PLAN.md §6.

Entries for each implemented change will be added here with: what changed, files, DB impact, how it was tested, how to roll back.
