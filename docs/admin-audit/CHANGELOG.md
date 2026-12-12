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

## 2026-12-09: Phase 2 (correctness)

### 2.1 One approval path for payments and enrolments
* New `App\Services\Admin\PaymentService` handles approve, reject and archive, and new `EnrolmentService` handles approve, reject, activate and deactivate. Each runs in one database transaction with the rows locked.
* Both payment screens use the payment service: "Payment Info" (`Admin\PaymentController`) and the older "Paid member" screen (`PaidmemberController`).
* **Bug fixed, larger than the audit said.** `hasActiveSubscription` used `=` instead of `==`. Because of operator precedence it *always* answered "no subscription", so every approval restarted the subscription from today: approving a second instalment reset an active student's dates and lost their remaining days. Now a running subscription keeps its dates and the amount is added to `paid`.
* **Other approval fixes:**
  * The payment is applied to the student's **latest** enrolment row for the batch, not the oldest duplicate.
  * The same payment can't be approved twice; the old code had no lock, so a double click added the amount twice.
  * An approved payment can't be "rejected" (that left the enrolment active while the payment showed rejected).
  * A payment for a student with no enrolment is refused with a message instead of being marked approved.
  * The old "Paid member" approve only flagged the payment and never enrolled the student. It now enrols, and no longer rewrites the student's display ID.
* If the SMS or e-mail fails, the approval still stands and the admin is told that the notice wasn't sent. Before, the page crashed after the database had already been changed.
* Success and error messages are shown on the payment, enrolment, paid-member and search lists (new `admin/inc/flash` partial).

### 2.2 Bug fixes
* **Admin no longer logged out:** a failed student lookup used `Session::flush()` (11 places in `AdminController`), which logged the admin out. It now shows a message, and the admin stays in the admin area instead of being sent to the public homepage.
* **Debug pages removed:** the enrolment and payment-history `edit()` pages printed a debug dump (`dd()`); they now open the student's page.
* **Option list works:** `/admin/all/option/{id}` now works; the method didn't exist. The option edit page also links to the right question.
* **Batch category:** validation errors on create no longer go to a 404, and the missing "show" page now opens the edit page.
* **Batch package images kept:** editing a batch package without choosing a new image no longer erases the current cover image.
* **Manual subscription form** (student › payment page):
  * "Paid" now requires "days"; before, the subscription ended immediately.
  * Values are validated.
  * Only the latest enrolment row is changed.
  * The admin, not the student, is recorded as the author.
  * The reference goes only on the new or latest history row, not on all of them.
  * It runs in one transaction, and messages and errors are shown on the page.
* **Payment lists:** the "Paid member" and search lists no longer crash on payments whose student or batch is missing (orphan rows); those cells show "—".
* Removed a route to a controller method that never existed.

### 2.3 Archive instead of delete
* **Payment "delete"** (`/admin/paid/member/delete`) now sets `status = 2`, the value already used for removed payments. It used to delete the payment **and the student account**.
* **Student "delete"** sets `status = '0'` and clears the session token, so the student is logged out and the normal login refuses them. All payment records are kept.
* **Batch "delete"** sets `status = 0`. The batch leaves the admin lists, and its enrolments, payments, lectures and exams keep their link.
* **Limitation (student side, not changed):** three other student login paths (`StudentController:293`, `:1245` and the API login) don't check `status`, so an archived student could still sign in through them. This needs your approval to fix.
* Exams and lectures are still deleted as before. They are content, and their students' answers stay in the database either way.

### 2.4 Activity log
* New table `admin_activity_log` (migration `2026_12_10_000002`).
* Records who did what, with before and after values, for: payment approve, reject and archive; enrolment status changes; manual subscriptions; student and batch archive.
* Until the migration is run, entries go to the Laravel log, so nothing fails.

### 2.5 Indexes
* Migration `2026_12_10_000003` adds 16 secondary indexes (list in DATABASE-AUDIT.md §3).
* It only creates indexes that don't exist yet, and `down()` drops only these.
* On a copy of the 1.8M-row answers table the slowest index took 3.3 s locally, and a lookup on that table went from a full scan to 1 row.
* Migrate, rollback and re-migrate were tested on the test database. **None of the three new migrations has been run on the real local database or the server.**

**Tests:** 28 tests, 86 assertions, all passing. New ones cover:
* approval enrols and starts a 30-day subscription;
* a second instalment keeps the dates (the regression);
* no double approval;
* the latest duplicate row is used;
* refusal without an enrolment;
* reject rules;
* the old "Paid member" approve enrols;
* "Paid member" delete keeps the student;
* enrolment changes are logged;
* manual subscription rules;
* student and batch archiving;
* the repaired pages;
* not-found no longer logs the admin out.

Every page touched renders 200 against the local copy.

**Found, not a code bug:** the Gallery page needs a `notics` table. It is missing from the local copy but present in the older SQL dump, so production probably has it.

## 2026-12-09: Approved out-of-scope fixes (S2, S3, S5, archived login, S6 part 1)

* **bKash (S2, S3)**, in `BkashController`:
  * **Start of a payment:** the student comes from the login session and the price from the database (`batch_duration.bd_fee`, or the clinical case's `price`). The form's student id and amount are ignored, so the "1 taka" purchase and paying into another account no longer work. A logged-out request is sent to the login page.
  * **Completion:** details come from the gateway's answer, and the reference inside it was built by the server. The paid amount must cover the current price; otherwise nothing is granted and the case is logged with its transaction ID for follow-up.
  * **Replays:** each bKash transaction ID is recorded once (checked again inside a locked transaction), so replaying or refreshing the callback changes nothing.
  * **Enrolment row:** the latest enrolment row is updated instead of every duplicate.
  * **Certificate check:** back on. `BKASH_VERIFY_SSL=false` in `.env` turns it off only if the server has no CA bundle.
  * **Odd callbacks:** a callback without a payment ID, or a malformed gateway answer, no longer crashes.
* **Student profile (S5):**
  * `/student/profile/update` always edits the signed-in student; a form naming another student is refused.
  * The photo goes through `SafeUpload`, so PHP can no longer be uploaded.
  * A new mobile number or e-mail that another account already uses is refused, because they are login names.
  * The (disabled) API profile update also uses `SafeUpload`.
* **Archived students:** both student login paths (`studentLogin`, `loginSubmit`) now refuse accounts with `status = '0'`. The API login is commented out and not reachable.
* **Database dump in git (S6):**
  * `database/purebasic_before_modeltest.sql` is no longer tracked; the local file is kept.
  * Future `database/*.sql` dumps are ignored (except the empty test schema).
  * **Still open:** the file remains in earlier commits. Removing it from history means rewriting history and force-pushing, which affects every clone. That needs your go-ahead, and API keys and admin passwords should be rotated either way.
* **Tests:** 39 tests, 124 assertions, all passing. The bKash ones use a fake gateway: full payment enrols, a 1-taka payment doesn't, a replay is recorded once, an unknown student is refused, and a logged-out start goes to login. The profile ones cover: another student's profile refused, own profile saved, a taken mobile refused, a PHP photo refused, an archived student can't log in.
* **Noticed:** the local `.env` mail "from" address isn't a valid e-mail, so e-mailed login codes fail locally. Check production's `.env`.

## 2026-12-09: Phase 3 (admin shell and design system)

No database change. Every admin page gets the new frame; the content of each page is unchanged until Phase 4.

* **Design system:** `public/contents/admin/css/admin.css`, loaded after `sb-admin.css`.
  * Brand tokens (`--ad-*`): navy, text-safe cyan, teal for money, warm colours only for problems.
  * Shell, components (page header, card, KPI, status chip, empty state, table, pager, confirm dialog, toasts).
  * A restyle of the Bootstrap and DataTables markup the existing pages use, so they all look consistent now.
  * The CMS pages keep their own stylesheet; their `--cms-*` colours now point at the same tokens.
* **Layout:** `layouts/admin.blade.php`.
  * Navy sidebar grouped by job (Students, Courses, Learning, Website, Reports, Settings), driven by one list in `app/Support/AdminNav.php` that also sets the page title and the highlighted item.
  * Top bar: page title, student search, "View website", and a user menu with a working log-out (the old one pointed at a form that didn't exist).
  * Below 992 px the sidebar becomes a slide-in menu.
  * Skip link, visible keyboard focus, reduced-motion support.
  * `sb-admin.min.js` and its absolutely positioned footer are no longer loaded.
* **Confirm dialog:** `data-post` links now ask in a dialog instead of the browser's `confirm()`. Destructive wording gets a red button; a double click sends one request. The code moved to `public/contents/admin/js/admin.js`.
* **Student search:** `GET /admin/find-student?q=` (admin only).
  * An exact student ID opens the profile.
  * Otherwise it matches name, e-mail, or at least 4 digits of the mobile number (a +880 prefix is ignored). Archived students are listed last and labelled.
  * `%` and `_` in the query are matched literally.
  * The old by-mobile and by-name pages, which pass the input to MySQL `REGEXP`, are left in place for now (Phase 5).
* **Fixes found while checking:**
  * Payments page: when no report was loaded, an `@if` left the table and card unclosed, so the footer was drawn inside the card. The `@if` now closes where the loop ends. An unused script that would have sent a GET to the delete route was removed.
  * 29 legacy views emit one stray `</div>` (it used to close SB Admin's wrapper). The layout's `.ad-page` wrapper absorbs it so pages stay inside the main column; the views get cleaned up when each screen is rebuilt.
  * Book list: the inline `confirm()` was replaced by the dialog, so it no longer asks twice.
* **Checked:**
  * All 83 admin GET pages rendered: 79 return 200 and 2 redirect. The other 2 fail because the local database copy lacks the `subjects` and `notics` tables; that is not caused by this change.
  * Screenshots at 1440, 1024 and a true 390 px (iframe; headless Edge won't go below 492 px). The mobile menu was checked open.
  * The dialog was tested in Edge: it shows the link's message, Continue sends one POST with the CSRF token.
  * Tests: 45 tests, 199 assertions, all passing. New `AdminShellTest`: current page and title, every sidebar link is a real GET route that highlights itself, search by ID, name, e-mail and +880 mobile, literal wildcards, empty query.
* **Roll back:** revert the commit. No data is involved.

## 2026-12-09: Local mail setting

* The local `.env` had `MAIL_FROM_ADDRESS=mail.purebasic.com.bd`, a host name rather than an e-mail address, so e-mailed login codes failed. It now uses the SMTP account's own address. `.env` is not in git; **production's `.env` must be checked and fixed by hand.**

## 2026-12-09: Phase 4, step 1 (dashboard and enrolment list)

No database change; read-only queries only.

* **One definition per filter:** `app/Services/Admin/EnrolmentFilters.php` defines pending, active, ending in 7 days, subscription over, approved and rejected, plus batch, request age and student search. The dashboard counts with it and the enrolment list shows rows with it, so a tile's number is always the row count of the list it opens. "Active" uses the same rule as payment approval: approved, with an end date in the future.
* **Dashboard** (`admin/index.blade.php`, `DashboardStats`):
  * Four tiles:
    * **Waiting for approval:** last 30 days, with the oldest request's age; amber when older than 2 days.
    * **Active subscriptions:** with the number of students.
    * **New requests, 30 days:** compared with the 30 days before ("was N" when that base is under 5); amber on a drop of 30% or more from a base of at least 20.
    * **Ending in 7 days.**
  * A weekly chart of requests over 12 weeks; the current, unfinished week is dashed.
  * A "Needs action" panel with a link beside each item.
  * A batch table (active, ending, pending, new, approved in total), each number a link to its rows. Phone and WhatsApp lists are in each row; "Current" or "All" batches.
  * Numbers are read live on every load, with no cache.
  * **Not shown:** the money tiles, until you decide which column counts as money received.
  * **Why the 30-day window:** the local copy has 1,222 pending rows going back to 2022, nearly all abandoned sign-ups. The tile counts the last 30 days; the older ones are listed separately and labelled.
  * The test student login code is still shown (your earlier decision), in the panel footer.
* **Enrolment list** (`batch_student/index.blade.php`):
  * Filters are in the URL, so a list can be bookmarked and linked to.
  * Status tabs show counts, and switching tab keeps the other filters.
  * Search by student ID, name, e-mail or mobile; filter by batch and by request age.
  * 50 rows per page, server-side. The old view loaded every row into the browser.
  * The old red due rows are now an amber due amount.
  * Approve, Reject, Deactivate and Activate buttons, each behind the confirm dialog. After an action you return to the same filtered list (only when you came from it on this site).
  * The old POST filter form redirects to the same list as a link.
  * `batch_student/all_ajax.blade.php` is no longer used; it is left for the Phase 5 clean-up.
* **Checked:**
  * Screenshots at 1440, 1024 and 390 px, with today's date (the local data ends in April, so recent counts are 0 and the empty chart shows a message) and with the clock set to 20 April 2026 (busy state).
  * The Active list shows 46 rows, the same as a direct SQL count.
  * All 82 admin GET pages: same result as before (2 pages need tables the local copy lacks).
* **Tests:** 51 tests, 239 assertions, all passing. New `DashboardTest`:
  * A fixed fixture gives the expected numbers.
  * Every tile equals the row count of its list, and the per-batch counts match.
  * The dashboard shows no phone numbers, tokens or money.
  * Student search with +880.
  * The old form redirects.
  * Actions return to the filtered list, and never to another site.
* **Roll back:** revert the commit.

## 2026-12-09: Phase 4, step 2 (Payments and Students)

No database change.

* **Payments** (manual submissions, `paidmembers`), in `PaymentFilters` and `payment/index.blade.php`:
  * The list now starts from the payments. The old query started from enrolments, so 235 payments without a matching enrolment never appeared. They are listed now and marked "No enrolment", without an Approve button, because approval would be refused.
  * Tabs with counts: Pending (default), Approved, Rejected, Removed, All (everything not removed).
  * Filter by batch; search by student or transaction ID. 50 rows per page, server-side.
  * Columns: date, student, batch and plan length, amount, method and transaction, the due on the enrolment approval would use, status with approval date.
  * "Delete" is now **Remove**: it goes through `PaymentService::archive` (logged) and the row stays under "Removed". Nothing is deleted.
  * Actions sit behind the confirm dialog and return to the same filtered list. The old POST filter form redirects to the list.
  * The confirm dialog now also guards forms (`<form data-confirm>`), used for the DELETE form. Tested in Edge.
* **Students** (`student_info/all.blade.php`):
  * Tabs: Active (default), Archived, All. Search by ID, name, e-mail or mobile. Filter "Active subscription" uses the same rule as the dashboard, and a test checks the two counts agree.
  * Each row shows the photo (or the placeholder image), the number of active subscriptions and the last-change date (the sort order).
  * The top-bar search uses this list, so the separate results page from Phase 3 was removed.
  * The old "find by mobile" and "find by name" forms redirect to this list. They passed the input to MySQL `REGEXP`, where a stray "(" caused a database error.
* **Found:** manual submissions stop in December 2023. Since 2024 money received is recorded in `batch_subscription_history.paid`: bKash transactions and payments entered by staff, about 260 rows in 2026 so far. The dashboard money question is still open.
* **Left for Phase 5:** `payment/all.blade.php` and `batch_student/all_ajax.blade.php` are no longer used.
* **Checked:**
  * Screenshots at 1440 and 390 px.
  * All 82 admin GET pages: same result as before (2 pages need tables the local copy lacks).
  * Tests: 60 tests, 288 assertions, all passing. New: `PaymentListTest` (tabs, no-enrolment rows, search, logged Remove, old form redirect) and `StudentListTest` (tabs, literal wildcards, subscription count equals the dashboard, old forms safe).
* **Roll back:** revert the commit.

## 2026-12-09: Phase 4, step 3 (Batches, Course cards, Durations & fees)

No database structure change. One behaviour change, to protect data: removing a course card now archives it instead of deleting it.

* **Batches** (`batch/all.blade.php`, `MembershipController@all`):
  * Each batch shows its durations and fees (each opens its edit page), its website card (Shown or Hidden) and its active students (linking to Enrolments).
  * A batch with no duration is marked "None": students cannot buy it. That is 33 of 88 in the local copy.
  * Tabs for Current and Archived. Archive (it already archived since Phase 2) is now offered in the list behind the confirm dialog, and a new **Restore** (`POST /admin/addmition/batch/restore/{id}`) brings a batch back. Both are logged.
  * The dialog says what archiving does: the batch leaves this list and the batch pickers on lecture, exam and notice forms; students keep their enrolments.
  * "Add duration" opens the form with the batch already selected.
* **Course cards** (`batchpackage/all.blade.php`):
  * Thumbnail (placeholder when there is no cover; none of the 74 cards has one), category, Shown or Hidden, and a filter for website visibility.
  * **Remove** used to delete the row permanently. It now sets `status = 0` (the list shows status 1 only), logs it as `course_card.archive`, and keeps the record.
* **Durations & fees:** the same table style, plus a `?batch=` filter. The add and save messages now display; they used to flash an empty value.
* Name searches on these pages match `%` and `_` literally.
* **Checked:**
  * Screenshots at 1440 px.
  * All 82 admin GET pages: same result as before.
  * Tests: 64 tests, 312 assertions, all passing. New `BatchScreensTest`: fees, card and active count per batch, the "None" marker, archive and restore are logged, removing a card keeps it, the batch is preselected.
* **Roll back:** revert the commit. If a card was removed after this change, set its `status` back to 1.

## 2026-12-09: Settle old dues by hand (owner request)

**Needs one migration on the server:** `2026_12_11_000001_create_enrolment_settlements_table` (creates one new table; no existing table or row is touched). Until it runs, the pages work but settling is switched off with a notice.

* **Outstanding dues** (`/admin/dues`, sidebar under Students):
  * Approved enrolments where payable is more than paid. Pending and rejected requests are not debts and are not listed.
  * The header shows the count and total for the current filters.
  * Filters: student, batch, subscription over or still running. Order: oldest first, or largest due.
* **Settle** (`/admin/dues/{enrolment}`), one enrolment at a time; no bulk action:
  * **Paid earlier:** money received outside the system. Adds the amount to `paid`. Needs the date received; the reference is optional.
  * **Waived:** written off. Lowers `payable`. Needs a reason.
  * The amount can't exceed the due. Every settlement asks for confirmation first.
  * Each settlement is a row in `enrolment_settlements`, holding payable and paid before and after, who recorded it and when, and is also written to the activity log.
  * **No renewal-history row is created,** so old money doesn't count as today's income. A future money tile can count settlements by their "received on" date.
* **Undo:** reverses one settlement's amount (later changes to the enrolment are kept), at most once, logged. The Settlements tab lists every settlement, undone ones included.
* On the Enrolments list, an approved row's due amount links to its settle page.
* **Checked:**
  * The migration was applied to the test database only. Screenshots of the list and the form were taken with one temporary fixture row in the test database, removed afterwards.
  * Tests: 70 tests, 356 assertions, all passing. New `DuesSettlementTest`: approved-only list and totals; paid and waived effects with before/after records; no renewal-history row; validation (more than the due, missing date, future date, missing reason, unknown kind) changes nothing; undo restores the due and can't run twice; redirects never leave the site.
* **Roll back:** revert the commit. Settlements already saved have changed `batch_students.paid` or `payable`. Undo them first: each row holds the before values.

## 2026-12-09: Bulk settlement of old dues, with preview (owner request)

**Migration change:** `2026_12_11_000001_create_enrolment_settlements_table` now also has a nullable `bulk_id` column. It hasn't been pushed, so the server runs the final version once. On the local copy the table already exists (empty, with `bulk_id`).

* **Bulk settle** (`/admin/dues/bulk`; "Bulk settle" button on Outstanding dues). **Super admins only, checked on the server**; staff get 403.
  1. **Criteria:** paid earlier or waived; batch; subscription (over by default, still running, or any); enrolled before a date; student. A note is required and saved on every row. "Paid earlier" also needs the date received (reference optional).
  2. **Preview:** the exact enrolments, oldest first, with live count and total. Rows can be unticked to leave them out. Nothing is saved at this step.
  3. **Confirm:** a "checked the list" tick plus a confirmation dialog. Every ticked enrolment is settled for its **full due**.
* **Safety:**
  * The preview carries a fingerprint of (enrolment, due) pairs. On save the rows are re-read inside the transaction; if anything changed (a payment or another settlement came in), the whole save is refused and nothing is written.
  * All or nothing: one transaction.
  * At most 3,000 rows per bulk; at most 900 unticked.
* **Audit:**
  * Every row is an ordinary settlement (before/after values, who, when) sharing one `bulk_id`.
  * One activity log entry for the bulk, with its criteria, count and total.
  * No renewal-history rows.
* **Undo whole bulk:** in Settlements, each bulk row links to "Bulk", which filters the list to that bulk and offers "Undo whole bulk" (all-or-nothing, logged). Single rows can still be undone one at a time.
* **Checked:**
  * Tests: 79 tests, 418 assertions, all passing. New `BulkSettlementTest` (9 tests): preview equals the rows saved, and saves nothing; criteria narrowing; validation; skipped rows untouched; fingerprint mismatch refuses everything; waived lowers payable; undo whole bulk restores every due and can't run twice; staff get 403 and no button.
  * The guest-guard test now also fills UUID route parameters.
  * Smoke: all admin GET pages unchanged.
  * A preview screenshot on the local copy: 220 old enrolments before 2024 (৳963,394). Preview only, nothing saved.
* **Roll back:**
  * First undo any bulks from the Settlements tab.
  * Then revert the commit.

## 2026-12-09: Phase 4 step 4a: Subjects, Chapters, Lectures

No migration. No row is deleted any more on these screens.

* **Subjects** (`/admin/all/subject`):
  * Current and Archived tabs, with counts of chapters and lectures per subject. The counts link to the filtered lists.
  * **Delete became Archive** (status 0) with Restore. It is refused while chapters or lectures use the subject.
  * **Renaming is refused while the subject is in use.** Lectures (`lecture_sheets.category`) and chapters store the subject's *name*, so a rename would hide those lectures from students. Order fields can still change.
  * New subjects get `slug` = name, as all existing rows have; before, it was saved empty. Duplicate names are refused.
  * Every change is written to the activity log.
* **Chapters** (`/admin/chapter/create`, moved from `BannerController` to `Admin\ChapterController`, same URLs):
  * List and add form side by side; filter by subject or name/ID; Current and Archived tabs.
  * The subject comes from `cat_id`. Before, the subject column was blank for 171 of 174 chapters.
  * Lecture counts link to the lecture list.
  * **Delete became Archive** with Restore. The student site already lists only chapters with status 1, so archiving hides a chapter as deleting did. The confirmation says how many lectures become unreachable.
  * Edit returns to the filtered list. Changes are logged.
* **Lectures** (`/admin/lecture-sheet`):
  * GET filters: title or ID, subject, batch, chapter, "in no batch". Pages of 50 instead of 1,000.
  * The batch list comes from one query instead of one query per row.
  * A notice links to the **144 lectures that are in no batch** (students can't see them).
  * Rows show the chapter, flag the **9 lectures whose chapter no longer exists**, and show free/video/PDF markers.
  * **Delete became Archive** (status 0; the lecture's batch links are kept) with Restore. Every student lecture page already requires status 1.
  * The old POST search redirects to the GET list.
* **Checked:**
  * Tests: 87 tests, 473 assertions, all passing. New `LearningScreensTest` (8 tests): usage counts; in-use subject not archived or renamed; archive and restore keep rows; slug and duplicate checks; chapter filter, add, edit, archive and restore; lecture filters and POST redirect; lecture archive keeps batch links.
  * Smoke: 78×200, 2×302, 2×500 (the 2 known missing local tables), unchanged.
* **Note for the owner:** if every lecture of a subject in a batch is archived, the student site can still show that subject heading with an empty list, because its subject list is built without the status check. It's a student-side query, so it's left as it is.
* **Roll back:** revert the commit. Archived rows keep status 0; restore them first if wanted.

## 2026-12-09: Phase 4 step 4b: Exams, Results, Question bank

No migration.

* **Exams** (`/admin/all/model`):
  * Filters: name or ID, batch, access (Premium/Free/not set), pattern. Pages of 50.
  * Per exam: batches, marks and minutes, **question count** (zero is flagged), **attempt count** (links to that exam's results).
  * Actions: Edit, plus a "More" menu (Questions, Preview, Solve sheet, Results, Delete). Replaces six unlabelled icon buttons.
  * Exams in no batch, and exams whose access is neither Premium nor Free (248 have `0`), are flagged.
* **Exam delete is refused once anyone has taken the exam** (`modeltest_answers` or `attent_modeltests`), so results never lose their exam.
  * An untaken exam can still be deleted, after a confirmation. The full row is saved in the activity log.
  * Archiving wasn't used: the student pages load exams without checking `status`, so an "archived" exam would stay visible.
* **Results** (`/admin/student/result`, new `Admin\ResultsController`):
  * Paginated, newest first, filtered by student, exam and date range. Score shows points of marks with right, wrong and skipped counts.
  * The old page loaded all 18,898 attempts and ran two queries per row, about 37,000 queries per visit.
* **Exam results** (`/admin/exam-wise-result/{id}`): attempts, number of students, average and highest score, then a ranked list (100 per page). The exam list's "Results" links here, not to the student-styled page.
* **Question bank:**
  * The topic list shows question counts.
  * A topic is deleted only when it has no questions (student pages ignore its status). The deletion is logged.
  * A missing topic now gives a 404 instead of a 500.
  * The question bank's five route names no longer clash with the exam routes (`qb.*`). No view used them by name.
* **Checked:**
  * Tests: 93 tests, 508 assertions, all passing. New `ExamScreensTest` (6 tests): exam filters and counts; delete refused with answers or attendance; untaken exam deleted and logged; results filters (student, exam, dates); ranking and summary; question-bank topic delete guard; 404s.
  * Smoke unchanged.
* **For the owner:**
  * Hiding an exam or question-bank topic from students without deleting it would need the student pages to check `status`. That's a student-side change, not made here.
* **Roll back:** revert the commit.

## 2026-12-09: Student profile page (owner request)

No migration. Read-only page.

* `/admin/student_info/{id}` (new `Admin\StudentProfileController`) replaces the bare list of nine links.
* **Header:** photo (or placeholder), name, ID and code, mobile, joined date, and chips for active subscriptions, pending requests (linked to Enrolments) and the login-code setting.
  * Actions: Edit profile, plus a "More" menu with the old "view as the student sees it" pages and the login-code switch (confirmation as before).
* **Tiles:**
  * Enrolments: active and pending counts.
  * Paid, of payable.
  * Due: links to Outstanding dues for this student.
  * Exams taken: links to Results for this student.
  * **Money counts approved enrolments only**, as on the Dues screen.
* **Enrolments:** every enrolment with its status (active, ends soon, expired, pending, rejected), subscription dates, paid and payable, and due. An approved due links to its settle page.
  * Old zero dates (`0000-00-00`) show as unknown instead of "30 Nov -0001".
* **Recent exam results:** the last 10, with a link to all.
* **Money received:** renewal-history rows and payment submissions with their status, plus a count of manual settlements.
* **Details:** only the fields that are filled in.
* Unknown IDs now return 404 instead of a page of links.
* **Checked:** 96 tests, 523 assertions, all passing. New `StudentProfileTest` (3 tests). Smoke unchanged. Screenshots at desktop and phone width.
* **Roll back:** revert the commit.

## 2026-12-09: Phase 4 step 5: Notices, Banners, Books, Downloads, Help videos

No migration. Website content (`/admin/cms`) was already redesigned and is unchanged.

* **Notices:**
  * Search, a "shown to" filter (website or a batch), pages of 50.
  * Each notice shows its text preview, link, batch and how many students it was sent to.
  * The batch-name lookup per row is gone.
  * Delete still removes the notice and its delivery rows (that's what takes it off students' feeds). The full rows are now saved in the activity log first, and the confirmation says how many students are affected.
* **Banners:** batch names instead of batch IDs, thumbnails, labelled buttons.
* **Books:** labelled buttons, missing titles flagged. Delete is logged.
* **Downloads:**
  * The old Delete button did nothing (`href="#"`). It's now **Archive**, with Restore and an Archived tab. Every reader of download links checks status, so archived links disappear for students.
  * Each link shows its site and opens in a new tab.
* **Help videos:** the page was titled "Batch Duration & Fees"; now it's a list of tutorials and answers in order.
* **Uploaded files are no longer erased:** book delete used to remove the cover image file. Banner and book deletes now keep their image files and log the row.
* **Checked:**
  * Tests: 100 tests, 550 assertions, all passing. New `WebsiteScreensTest` (4 tests): notice filters, sent counts, and delete logged with delivery rows; downloads archive and restore; book delete keeps the image file; banner and help lists.
  * Smoke unchanged.
* **Roll back:** revert the commit.

## 2026-12-09: Student edit-profile page (owner request)

No migration.

* `/admin/updateProfile/user/{id}` (now `Admin\StudentProfileController@edit/update`). Before, it rendered inside the public website layout as six raw inputs: no validation, and the new password typed into a plain text box.
* **Form:** admin layout with sections for name and sign-in, professional, personal and password. It covers all 14 profile columns; before, only name, mobile, e-mail and address.
* **Validation:**
  * Required name and mobile; phone format; e-mail format.
  * **A changed mobile or e-mail is refused if another active student signs in with it.** Existing duplicates (101 mobiles, 231 e-mails) don't block other edits.
* **Password:**
  * Optional, masked, typed twice, at least 6 characters.
  * Still stored as MD5, because the student login checks MD5.
* **Logged:** only changed fields are saved and logged, never the password. Afterwards the page returns to the student profile with what changed.
* **Checked:** 103 tests, 574 assertions, all passing (3 new in `StudentProfileTest`). Smoke unchanged.
* **For the owner:** student passwords are MD5 hashes, which are weak. Moving to bcrypt needs a change to the student login (rehash on next sign-in). That's outside admin scope; it needs approval.
* **Roll back:** revert the commit.

## Pending approval

* Phase 0–5 items in IMPLEMENTATION-ROADMAP.md.
* Owner decisions in ADMIN-REDESIGN-PLAN.md §6.

Entries for each implemented change will be added here with: what changed, files, DB impact, how it was tested, how to roll back.

## 2026-12-09: Phase 5 (clean-up, part 1)

* Removed 42 admin Blade views that no route or include reached any more, and the AdminController / BannerController methods that only served them. No route, table or data changed.
* Stray and missing `</div>` tags fixed in 80 legacy views: 75 had one extra close at the end (left over from SB Admin's `#wrapper`), and 5 left one or two divs open. The fix was checked page by page: the source counts matched the rendered output for all 71 admin pages that could be rendered, and the rendered DOM is the same as before.
* The layout now closes `.ad-page` itself; the old workaround comment is gone. A new test (`AdminShellTest::test_every_admin_view_balances_its_divs`) fails if an admin view's content section leaves a `<div>` open or closes one too many.

## 2026-12-09: Roles, permissions and the admin activity log

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Roles | **Super admin** is built in and may do everything. Other roles are rows in `admin_roles`, each with permissions in `admin_role_permissions`. A permission is `<module>.view` or `<module>.manage`; modules are the sidebar items. One extra ability: `dues.bulk` (bulk settlement, previously super-admin only). | new migration `2026_12_12_000001_create_admin_roles_tables` (**additive**: 2 new tables and nullable `users.disabled_at`; it stores the old `staff` role with the full access it had, minus the activity log) | `migrate:rollback --step=1` drops only what it added |
| Enforcement | `admin` middleware (`App\Support\AdminAccess`): GET pages need view; everything else needs manage, except 8 read-only search/loader POSTs. An admin URL that belongs to no module is **super admin only** (fail closed); a test checks every admin route. Admin users and roles: super admin only. The sidebar and the student search box show only what the role can open; other pages show a "No access" page (403). | none | revert commit |
| Admin users | New list, add and edit screens at the old URLs (`/admin/all/user`, `/admin/create/user`, `/admin/view/user/{id}`), with last sign-in and last activity. "Delete" now **switches an account off** (`disabled_at`): it is signed out and can't sign in, and its history stays. You can't switch off or demote yourself, nor the last active super admin. New "My account" page (`/admin/account`): own name and password (current password required). The old UserController methods, the 3 old views and the unrouted `Admin\UserController` are removed. | none (accounts are never deleted) | revert commit |
| Activity log | `/admin/activity`: tabs (everything / changes / sign-ins / requests), filters (who, search, subject, dates), before → after details. Logged now: sign-in, sign-out, failed sign-in (attempted e-mail), lockout, password reset, refused switched-off account, and **every data-changing admin request**. A request entry holds the method, URL, route, HTTP status, the message the admin saw, and the submitted fields; fields named like password/token/otp/secret are stored as `[hidden]`, and long values are cut. Read-only pages are not logged. | rows in `admin_activity_log` (existing table) | revert commit |

**Before the migration runs on the server** everything keeps working as before: super admin and staff keep full access, and the Roles page says the migration is needed.

## 2026-12-09: Fixes found while checking Site settings

| Item | Change | DB impact |
|---|---|---|
| Site settings would not save | Saving with any field empty (e-mail, phone or description) was a server error: Laravel turns an empty field into `null`, and `business_settings.value` is NOT NULL. An empty field is now saved as an empty text. Test added. | none |
| Add exam page crashed | `/admin/add/model` (the "Add exam" button) loaded `App\Subject` from a `subjects` table that doesn't exist, and the form never used it. The query is removed. | none |
| Gallery removed from the admin | `/admin/all/photos` crashed: its model read a `notics` table that doesn't exist (also missing in the production backup), and no website page shows gallery photos (the site menu's "Gallery" link goes to the home page). Its 7 routes, the controller methods and 4 views are removed, along with the sidebar item and the `gallery` permission. `App\Notic` is kept because the public `WebsiteController` still imports it. | none (the table never existed) |
| Old student lookups replaced | The three bare "find by ID / mobile / name" pages are gone. Their URLs redirect to the Students list, and posts from the old forms go to the top-bar search (an exact ID opens the profile, anything else lists matches). | none |

Not changed (student-facing, outside the admin scope): `WebsiteController` line ~910 also reads the missing `subjects` table.

## 2026-12-09: Course content and class schedules

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Class schedules | New admin section (Courses → Class schedules, `/admin/schedules`). A schedule is a list of weeks: title, start and end dates, live class and exam dates, topics, recorded videos and minutes, plus an optional note (rich text) and a link. "Add week" fills in the next week's dates. A new schedule can start blank, as a copy of an earlier one moved to a new Week 1 date, or by pasting the HTML of a page like `pgbatch_schedule.html` (checked against the live page: 20 weeks read). | new migration `2026_12_13_000001_create_course_documents_tables` (**additive**: 2 new tables; adds the 2 new permissions to the `staff` role if it exists) | `migrate:rollback --step=1` drops only the 2 new tables |
| Course content | New admin section (`/admin/course-content`): sections with a rich-text body, topics and a link. A page can be only a Google Drive link (file, Doc, Sheet or folder): it is embedded on the page with an "Open in Google Drive" button. Any section link can also be a Drive link. | same tables | same |
| Public pages | Published pages are at `/class-schedule/{slug}` and `/course-content/{slug}`, in the PG schedule's layout (week cards, Live/Exam tags, "This week", printable). Drafts are hidden from everyone except signed-in admins. Pages carry `noindex`. | none | revert commit |
| Course cards | From the editor, a published page can be set as the schedule link (`fild_5`) or content link (`fild_4`) of chosen course cards; the website and the student dashboard already open those links. The old value is kept in the activity log. A page can't be deleted while a card links to it. | updates `batchpackages.fild_4` / `fild_5` only for the cards the admin ticks | set the link back on the Course cards page |
| Rich text | New editor (bold, italic, headings, lists, links, tables) on these pages. Everything saved is cleaned server-side (`App\Support\RichText`): only formatting tags and http/https/mailto/tel links are kept; scripts, frames, images and styles are removed. | none | revert commit |
| Permissions | Two new modules for roles: `course_content` and `schedules` (view / manage). Every create, edit, publish, card link and delete is in the activity log. | none | revert commit |

Not changed: the text fields of notices, help, reviews and category descriptions stay plain text, because the student and website pages print them as plain text; rich text there would show raw tags to students.

## 2026-12-09: Student passwords, student record tabs, live login codes

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Student passwords | New and changed student passwords (registration, reset, profile, admin edit) are stored with bcrypt (`App\Support\StudentPassword`). Existing MD5 passwords keep working; each is re-stored as bcrypt the next time that student signs in with the right password. No password is reset and no bulk update runs. | `students.password` of a student who signs in (one row at a time) | **Don't revert only the code**: students already upgraded would be refused. Revert together with a version that still accepts bcrypt. |
| Subjects page | `App\Subject` now reads the `categories` table (the admin's Subjects page edits it; there is no `subjects` table). Fixes the crash on `/lecture-sheeet-view`. | none | revert commit |
| Student record tabs | A student's page now has tabs: **Overview**, **Subscriptions** (each batch with its renewal history and the "record a payment or set the end date" form, which needs Enrolments manage), **Course access** (the content, schedule, live class and discussion links of the student's course cards) and **Exams** (exams open now, and every result). The old "view as student" URLs (`/admin/payment/user/{id}`, `lecture`, `live_class`, `discussion`, `exam`, `modeltest`) open these tabs; `/admin/profile/user/{id}` (which crashed) opens the overview. They used to render the public website's layout. The student's own pages are unchanged. | none | revert commit |
| Login codes | The Students list has a **Login code** column, and a "Waiting for a login code" strip lists codes requested in the last 15 minutes. Both refresh every 4 seconds while the tab is open, without reloading (`/admin/student_info/otps`, not cached). A code disappears once the student enters it. Needs Students view. | none (read only) | revert commit |

## 2026-12-09: Rich text for notices and help answers

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Notices | The notice box on Add and Edit notice is the rich-text editor. Saved text is cleaned (`App\Support\RichText::clean`: formatting, lists, links and small tables only). The students' **Notices** page now shows the formatting; older plain-text notices keep their line breaks. The home page still shows notices as text only. | new and edited notices store cleaned HTML | revert commit (stored HTML would then show as tags on the Notices page) |
| Help | Add and Edit help item are one new form: choose **Answer** (a question with a rich-text answer) or **Tutorial video** (a link). Validated; an answer is cleaned the same way. The Help page and the course pages' FAQ show the formatting; older plain answers look as before. | new migration `2026_12_14_000001_widen_help_details`: `help.details` varchar(500) → TEXT, **no value changes**; rollback refuses if any value is longer than 500 | `migrate:rollback --step=1` |
| Not changed | Reviews (one-line quotes in a slider) and category descriptions (not shown on any page) stay plain text. The website's start-up notice (`batch_id = public`) is still printed as stored; if it is edited, saving cleans it, so its inline colours are dropped. | none | |

## 2026-12-09: Hide exams and question-bank topics from students

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Admin | Exams and Question bank have two tabs, **Shown to students** and **Hidden**. An exam's More menu has "Hide from students" (with a confirmation) or "Show to students"; a topic has Hide / Show buttons. Hidden items can still be edited, and their questions, results and attempts are kept. Each change is in the activity log (`exam.hide`, `exam.show`, `question_bank_topic.hide`, `question_bank_topic.show`). | sets `modeltests.status` / `question_bank_groups.status` to 0 or 1 for the one item | Show it again |
| Student side | The batch exam lists, free exams, special exams, clinical cases and free-exam counts leave out hidden exams; the question bank menu leaves out hidden topics. A hidden exam can't be started ("This exam is not available any more"), but a student who already took or started it still reaches it, its result and its solve sheet. A hidden topic's address goes to the first visible topic. A class page's quiz button stays, and shows the same message if its quiz is hidden. | none | revert commit |
| Note | Existing exams and topics all have status 1, so nothing disappears until an admin hides it. Admin edit pages no longer require status 1, so hidden items stay editable. | none | |

## 2026-12-09: Categories (`/admin/batch-categories`) rebuilt

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Forms | Add and Edit were Bangla-only and printed `@error(...)` / `@enderror` as text (Laravel 5.7 has no `@error`), which also marked every field red. One English form in the admin style replaces them, with real error messages. The address name (slug) is made from the name when left blank. | none | revert commit |
| Active switch | Unticking **Active** on Edit did nothing (an unticked box isn't sent). It now saves. The list shows inactive categories too (All / Active / Inactive tabs); before, they vanished and couldn't be switched back on. | `batch_categories.status` when an admin saves | revert commit |
| Website (approved by the owner) | An inactive category is hidden: no filter link on the courses page (`/batches`), no tab in the home page's categories section, not in the header search's category list, and `/batches/category/{id}` goes to `/batches`. Its course cards stay on the website under All courses. | none | revert commit |
| List | "Admission count" always showed 0 (no such data). It now shows course cards (on the website / all), plus parent and sub-category counts and the website address. | none | revert commit |
| Delete | A category used by course cards, or with sub-categories, can't be deleted (the cards would lose their category); switch it off instead. Creates, edits and deletes are in the activity log with the before and after values. | none | revert commit |

## 2026-12-09: Course cards (`/admin/batchPackage`) add and edit rebuilt

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Form | Add and Edit are one form in the admin style, in sections: card (batch, title, who it's for, duration, category, fees), links for students (content, schedule, discussion group, live class), lessons (take lessons from another batch, first week), cover photo and promotion video, and the old card fields (extra line, "view more" link) folded away. The batch list shows which batches already have a card; picking a batch fills the title. The category list comes from Categories instead of fixed names (the list page too). | none | revert commit |
| Validation | Before, nothing was checked (the rules were commented out) and Add started with sample text (fees "6500 Taka…", root batch 49, first week 11) that was saved if not cleared. Now batch and title are required, a batch can have only one active card, and a changed "take lessons from" / "first week" must be a real batch / a week number 1–60. Errors show beside the field. | none | revert commit |
| Old cards | Older cards keep feature text in the numbered fields. It is shown as is, flagged "Not a web address" on link fields, and never rewritten unless the admin changes it. | none | |
| Empty values | An empty link field is saved as empty (NULL) instead of the text `null`, which students saw as a broken "Join" / "Schedule" button. Empty "take lessons from" / "first week" stay the text `null`, which the lesson pages expect (a real empty first week was read as week 0). | only the card being saved | revert commit |
| Other | Unticking "Show on the website" saves; the cover photo is kept unless a new one is chosen or "Remove" is ticked (the file stays on disk). Adds and edits are in the activity log with only the changed fields (`course_card.create`, `course_card.update`). Edit has a "Remove this course card" link (archive, as on the list). | none | revert commit |

## 2026-12-09: Notices add, edit and view rebuilt

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Add | One English form in the admin style. "Send to" is now an explicit choice: **Students of these batches** (a filterable tick list instead of a multi-select box that needed Ctrl-click) or **The website**. Before, forgetting to pick a batch silently published the notice on the website. Title is required and errors show beside the field; each batch still gets its own copy, made in one transaction and logged (`notice.create`). | none | revert commit |
| Edit | Shows who it was sent to and how many students read it. Saving a change used to always clear every read mark (the notice showed as new to everyone, even after a typo fix); that is now the **Show as new again** box, ticked by default, and nothing is cleared when nothing changed. Changes are logged with the number of read marks cleared (`notice.update`). An unknown id is a 404 instead of a blank form. | clears `notification_history` rows for that notice only when the box is ticked (as before) | revert commit |
| View | The detail page crashed for website notices (no batch). It now shows the notice as students see it, its link, who it went to, read count and last change, with an Edit button. | none | revert commit |

## 2026-12-09: Lectures add and edit rebuilt, missing YouTube ids page

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Batch links (bug) | Saving an edit deleted all of the lecture's batch links and re-added the ticked ones. With no batch ticked it crashed after the delete, leaving the lecture in no batch, and links to archived batches (not listed on the old form) were lost. Now only links that were unticked are removed and new ones added, in one transaction; at least one batch is required, and archived batches the lecture is in are listed and kept. | `lecture_batches`: only the rows that changed | revert commit |
| Creation date (bug) | Every edit overwrote `created_at` with the current time. It is kept now; `updated_at` is set instead. | none | revert commit |
| Form | One English form in the admin style: topic, subject (from Subjects instead of a fixed list), chapter (grouped by subject, filtered to the chosen one), order (blank: last in the chapter), YouTube video (address or id, with a thumbnail; the website player is made from it), notes and files, batches (filterable tick list), free lecture, quiz (exam number, checked), paid clinical case with price. The raw player HTML box and the doctor/student level radios are gone; stored values stay. The old View page now opens the form. | none | revert commit |
| Validation and log | Topic, subject, chapter and one batch are required; YouTube ids, quiz numbers and prices are checked; old values that don't fit (e.g. quiz "yes") are kept while unchanged. Adds and edits are logged with only the changed fields and batch links (`lecture.create`, `lecture.update`). | none | revert commit |
| Missing YouTube ids | `/admin/edit/lecturesheetupdate` is a table of current lectures without a YouTube id (now also those stored as NULL), newest 30, with the id read from the website player. Only filled boxes of still-empty lectures are saved, each logged (`lecture.youtube_id`). The lecture list links to it with a count. | `lecture_sheets.youtube_video_id` for the lectures saved | revert commit |

## 2026-12-09: Batches and Durations & fees add/edit rebuilt

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Batch type (bug) | The old Edit form never preselected the batch's type, so every save set it to "Medicine" (Online and Dentistry batches were silently changed). The type is now preselected, and an older value not in the list is kept. | none | revert commit |
| Batch form | One English form: name (required), type, who it's for, duration and fee text, **access days** (`subscription_days`, used when a payment is approved by hand without a duration; it wasn't on the form before), delivery address switch, the old "Listed" switch. The side panel shows the batch's durations and fees (warns when there are none, so it can't be bought), its course card and active students. The internal batch number is set to the batch id, as the old form suggested. Adds and edits are logged with the changed fields (`batch.create`, `batch.update`); `created_at` is set on add and kept on edit. Archived batches can be opened. | none | revert commit |
| Durations & fees | Add and Edit are one form: batch (fixed once created, because enrolments point to the duration), access days and fee (required whole numbers; before, nothing was checked), note shown on the payment page, optional fixed end date (saved as the end of that day). Edit shows how many enrolments bought it. Logged (`batch_duration.create`, `batch_duration.update`). | none | revert commit |

## 2026-12-09: Exams add and edit rebuilt

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Batch links (bug) | Saving an edit deleted all of the exam's batch links and re-added the ticked ones; with none ticked it crashed after the delete, leaving the exam in no batch. Now only the changed links are removed or added, in one transaction, and at least one batch is required. Links that belong to a lecture are left alone. | `modeltest_batches`: only the rows that changed | revert commit |
| Hidden new exams (bug) | The old Add form saved "no lecture" as lecture 0, which kept a new exam off its batch's exam list until someone edited it (9 exams still have such links). New exams store no lecture; saving one of those 9 exams sets their link to none, so it appears in the list. | `modeltest_batches.lecture_id` 0 → NULL for the exam being saved | revert commit |
| Form | One English form: name, kind (Regular, BCS, Lecture quiz, Clinical case, Foreign; before, Edit showed it but never saved it), access (enrolled students / free), order, total marks, time in minutes, solve sheet link, batches (filterable tick list). The side panel shows the number of questions (with a link), how often it was taken and which lectures use it as their quiz. Delete is offered only while nobody has taken it (as on the list). The old View page now opens the form. | none | revert commit |
| Validation and log | Name, kind, access, marks, minutes and a batch are required; old values that don't fit (type "0", time "00", "Regular Exam") are kept while unchanged. An empty solve sheet stays the text `null` that the result pages expect. Adds and edits are logged with the changed fields and links (`exam.create`, `exam.update`). | none | revert commit |

## 2026-12-09: Exam questions rebuilt (answers of past attempts protected)

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Option ids (bug) | Students' saved answers (`modeltest_answer_details`, ~1.8M rows) point to option ids. Saving a question deleted and re-created all its options with new ids, which broke the answer review of everyone who had taken the exam. Options are now updated in place; new ones are added; a removed one is deleted only while nobody has taken the exam. | `options`: only the rows that changed | revert commit |
| Guards | Once an exam has been taken, its questions can't be deleted (before: deleted at once, options left behind) and the unused "replace all questions" endpoint (`/admin/addQuestionsToTest`) refuses. Deleting a question of an untaken exam removes its options too, and the full rows go to the activity log. | none | revert commit |
| Question list | `/admin/questions/{exam}` lists every question with its options, correct ones marked, MCQ/SBA, whether it has an explanation, with Edit (and Delete while not taken). A note explains the rules for a taken exam. | none | revert commit |
| Question form | One English form for add and edit: question, type (MCQ: each option true/false; SBA: exactly one correct, enforced), options A–E with "Add option", explanation and solve link. Add offers "Add and write the next". The separate option pages of exams now open the question form. Adds, edits and deletes are logged (`question.create`, `question.update`, `question.delete`). | none | revert commit |

## 2026-12-09: Question bank topics and questions rebuilt

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Topics | Add and Edit are one English form: name, order, subject, chapter (only the chosen subject's chapters; a chapter of another subject is refused). Before, nothing was checked. Saving a new subject or chapter also updates the copies its questions keep, so the student menu stays consistent. Adds and edits are logged (`question_bank_topic.create`, `question_bank_topic.update`). The read-only View page and the separate "solve sheet" page are replaced by the question list, which marks correct options. | `question_bank_questions` subject/chapter copies of that topic's questions when the topic moves | revert commit |
| Questions | Same list and form as exam questions, plus a **Free preview** switch: MCQ/SBA rules, at least two options, options updated in place (before, deleted and re-created on every save), "Add and write the next". Deletes remove the options too and keep the full rows in the activity log (`question_bank_question.*`). | none | revert commit |
| Removed | Unrouted code in the question bank controller (an option editor that wrote to the **exam** options table, and a "replace all questions" builder) and the old option pages (`admin/option/*`), which no route reaches any more. | none | revert commit |

## 2026-12-09: Banners add and edit rebuilt

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Upload path (bug) | New images were saved to a fixed server path (`/home/purebasic/public_html/...`), so uploads failed on any other setup. They now go through the safe upload helper into `public/uploads/banner` (type checked from the file's content, random name). | none | revert commit |
| Form | Add and Edit are one English form: image (required when adding; on edit, leave empty to keep it, and a new one replaces it while the old file stays on disk), batch link chosen from a list (before, a number typed by hand and never checked; "no link" is allowed), Active switch (before, not editable). Edit opened with a missing id now returns 404. A note says that the current home page doesn't show banners (only the old, unused home view reads them). | none | revert commit |
| Log and list | Adds and edits are logged with the changed fields only (`banner.create`, `banner.update`); "Nothing changed." when nothing did. Delete from the edit page returns to the list. The list shows Active/Inactive. | none | revert commit |

## 2026-12-09: Books and Downloads add and edit rebuilt

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Book cover files (bug) | Replacing a book's photo deleted the old file from disk. The old file is now kept (uploaded media is never removed). | none | revert commit |
| Books form | Add and Edit are one English form: title (required) and cover photo (required when adding; on edit, leave empty to keep it). The read-only View page now opens the form, and the list's View button is gone. Delete is also offered on the edit page and returns to the list. Adds and edits are logged with the changed fields only (`book.create`, `book.update`); "Nothing changed." when nothing did. | none | revert commit |
| Downloads form | The old Add page (typo'd input types, every field required, nothing checked on the server) is one English form for add and **edit, which didn't exist before**. Fields: name, download address (must start with http:// or https://, which the website's Books page needs to show a working link), order (whole number; a new link is proposed as last) and an optional cover image (the website draws a coloured cover without one). The list has an Edit button; an archived link's form says it is hidden. Adds and edits are logged (`download.create`, `download.update`). | none | revert commit |

## 2026-12-09: Old result, preview and solve-sheet pages retired; course card category fix

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Course card category (bug) | `batchpackages.batch_category` was TINYINT (largest value 127) and MySQL strict mode is off, so a course card saved with a category id of 128 or more was silently linked to category 127. Migration `2026_12_15_000001` widens it to INT; every stored value stays as it is, and the rollback refuses to narrow it if any value no longer fits. **Run `php artisan migrate` on the server.** | `batchpackages.batch_category` TINYINT → INT (values unchanged) | `php artisan migrate:rollback --step=1` |
| Category images | Replacing, removing or deleting a category no longer deletes its image file (uploaded media is kept). The delete confirmation says so. | none | revert commit |
| Old result pages | `/admin/student/ex/result`, `/admin/exam-wise-result`, `/admin/student/vie/result/{id}` and `/admin/student/view/result` (old pages, no longer linked) open Results or the exam's ranked list. | none | revert commit |
| Exam preview and solve sheet | `/admin/view/{exam}` and `/admin/solve/{exam}` used the student layout, and the preview's form posted to a route that doesn't exist. Both open the exam's question list, which shows every question with its correct options; the two entries are gone from the exam list's More menu. | none | revert commit |

## 2026-12-09: Student summary rebuilt; Locations feed the homepage

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Student summary | The report ran 3 queries per student (a large batch took minutes) on an old-style page with a POST form. It now uses 4 grouped queries and the admin layout: choose a batch (the address keeps `?batch=`, so it can be linked or refreshed), students ranked by total, with quiz, exam, video and total marks and a link to each student. **Same marks as before**: checked against the old formula on three batches (1 258, 87 and 802 students, no difference). The old POST address redirects. | none | revert commit |
| Homepage locations (website change, requested) | Admin → Locations (with its Active and "Show on homepage" switches) was not used by the website; the homepage section only listed branches typed into the section itself. The "locations" homepage section now lists every location that is Active and ticked for the homepage, then the branches typed into the section (a name already listed is shown once, so nothing disappears from the live page). A link that is not an http(s) address is shown without a link instead of `#`. | none | revert commit |
| Locations admin | The note now says which section shows the list (and warns if that section is hidden); "Mark for homepage" reads "Show on homepage". The separate "section title" box is removed: it was never shown on the website (the section's own title and subtitle are). Its stored value is kept. The section's content page lists the branches coming from Locations. The CMS overview no longer calls Locations "not yet shown". | none | revert commit |

## 2026-12-09: One rule for video study marks

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Video marks (bug) | Three places computed them differently: the app (`/api` profile result) and the old web result page gave 2 marks per watch row, Admin → Student summary gave 2 per lecture watched at least twice. Watch rows can be duplicated (two page loads at once both insert one; 575 extra rows, 210 students locally), which added marks that weren't earned. All three now use `App\Support\VideoMarks`: **2 marks per distinct lecture of the batch the student opened**, which is what students saw before, minus the duplicates. Students with duplicate rows see a lower, correct video mark; the admin report now shows higher video marks than before (every opened lecture counts, not only those watched twice). No rows are changed or deleted. | none | revert commit |

## 2026-12-09: Admin sign-in page rebuilt

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| `/login` | The default Laravel template (unbranded, "E-Mail Address", centred grid) is replaced by a standalone page on the admin styles: a brand panel on wide screens (soft animated light, a line-drawn tooth, floating subject icons, the website's Montserrat headline and cyan highlight; no numbers), a sign-in card with a time-of-day greeting, icons in the fields, password show/hide, a Caps Lock warning, a "Keep me signed in" switch, a clear error above the form, a "Signing in…" state that resets when coming back with the browser's Back button, a link for students to their own sign-in, and "Back to website". Phones get the card only. All motion stops when the device asks for reduced motion. Password managers get the right `autocomplete` hints; the page asks search engines not to index it. Sign-in itself (throttling, switched-off accounts, the activity log entry) is unchanged. "Forgot password" stays hidden, as before, until mail sending is confirmed on the server. | none | revert commit |

## 2026-12-09: Missing course categories made visible and recoverable

| Item | Change | DB impact | Rollback |
|---|---|---|---|
| Homepage "Course Categories" section | The live database has no course categories (`batch_categories` is empty), so the section's category picker was an empty list with no explanation. The page now says so and links to Categories with a "Create a category" button. | none | revert commit |
| Categories page | Lists category numbers that course cards point to but that don't exist (live: no. 2 with 73 cards, no. 1 with 1 card), with example card titles and a **Create it** button. The form says which cards will be in it; the new category keeps that exact number, so those cards are in it straight away. A number that isn't missing, or that no card uses, is ignored and the category gets a normal new number. | inserts only the category the admin creates | revert commit |

## 2026-12-12: New homepage design

* Backup branch `backup/before-home-redesign-2026-12-12` points at the code before this change.
* Homepage rebuilt to the new design (dark hero with track card, batch finder, features, free-trial band, mentors, three steps, contact). New layout `layouts/home`, header and footer in `website/home/`, styles in `public/assets/css/home.css`, script in `public/assets/js/home.js`.
* Every block is a Homepage section edited in Admin → Homepage sections. New section types: Hero (new design), Batch finder, Features grid, Call-to-action band, Numbered steps, Contact. Each saves its one-off fields and its list together; the heading is edited on the same page.
* Batch finder cards are the website courses (Courses → Website). A track groups course categories; categories with a name become filter chips. Prices are read from the fee text only when it names the currency (tk, Taka, BDT, ৳); otherwise the text is shown as written.
* Hero numbers can be typed or counted (courses on the website, registered students).
* Older section types still render below, unchanged (`website/home/legacy`). The Mentors section uses the new card style.
* Migration `2026_12_16_000001_add_new_design_home_sections` adds the new sections with the design's text, moves the existing sections down (order + 20) and the first Mentors section to position 5. Nothing is deleted or hidden. Tracks: Medicine gets category 1 and Dentistry category 2 when courses use them.
* Test: `NewHomeDesignTest`.

## 2026-12-12: Discounts, searchable dropdowns, date pickers

* **Discount** is a third settlement kind beside "Paid earlier" and "Waived". It lowers the enrolment's price (`batch_students.payable`), like a waiver, but needs no reason. It is given as an amount or as a percentage of the price; the server works out the percentage (rounded to whole taka) and records it as the reference, e.g. "12.5% of ৳4,000". It can never be more than what is due, and it can be undone like every settlement.
  * Outstanding dues: a Discount button beside Settle on each row.
  * Renewal history: a Discount column and a Discount button on each payment while the student still owes on that batch. The discount is linked to that payment.
  * Bulk settlement does not offer discounts.
  * Migration `2026_12_17_000001_add_history_id_to_enrolment_settlements` adds a nullable `history_id` column (additive). Until it runs, discounts still work but are not linked to a payment.
* **Searchable dropdowns:** every single-choice dropdown with 10 or more options (or `data-searchable`) gets a text box that filters the options as you type. The real `<select>` stays in the form, so what is submitted does not change. Opt out with `data-no-search`.
* **Date picker:** the lecture's "Class date and time" field has a calendar with an optional time row. The students' "Date of birth" fields have a calendar too. Values are written as `18/04/2021` or `18/04/2021, 9:00 PM`, the style most saved records use. The fields stay text: old values are not changed until a day is picked. Fields that were already date fields open the browser calendar on a click anywhere in the box.
* Test: `DiscountTest`.

## 2026-12-12: Mentor order

* Admin → Mentors has an Order column: type a number (1 is shown first) or use the up/down arrows, then "Save order". The add/edit form has the same Order field.
* The Mentors page, the About us page and the homepage Mentors section follow this order. Mentors without a number come after the numbered ones, in the old order (latest edit first; on the homepage, the section's own order).
* Saving the order writes only the new `serial` column; the mentors' dates are not changed.
* Migration `2026_12_18_000001_add_serial_to_mentors` adds a nullable `mentors.serial` (additive). Before it runs, the pages keep the old order and the Order controls are hidden.
* Test: `MentorOrderTest`.

## 2026-12-12: Data check, admission forms, rich-text mentor designation

Every admin list was compared with its table on a restored copy of the live database (read-only).

| List | Table rows | Shown | Result |
|---|---|---|---|
| Students | 5 183 | 5 183 (Active) | ok |
| Enrolments | 5 975 | 5 975 (All) | ok, including 62 whose student account no longer exists |
| Payments | 3 760 | 3 281 (All) + 479 (Removed) | ok |
| Outstanding dues | 364 approved with a due | 364 | ok |
| Batches / course cards / durations | 88 / 74 / 78 | 88 / 74 / 78 | ok |
| Subjects / chapters / lectures / exams | 21 / 174 / 4 752 / 485 | same | ok |
| Notices / banners / books / admin users | 71 / 4 / 4 / 2 | same | ok |
| Phone lists | 5 183 | 5 183 | ok |
| **Results** | 18 898 | 18 864 | **fixed**: 34 results of deleted exams were dropped; they now show as "Deleted exam #N" (also on the student page) |
| **Renewal history** | 2 785 (2021–2026) | years 2023+ only | **fixed**: the year list started at 2023, so 1 469 payments from 2021–2022 could not be opened; the list now holds every year that has payments |
| **Admission forms** | 734 | no page | **added**: read-only Students → Admission forms (BMDC no., session, college, address, batch, payment method, transaction ID), searchable |

* `orders` holds 11 rows, all ৳50 on 21 Sep 2023 with no status (payment-gateway tests); no page added.
* **Mentor designation** is edited with the rich-text editor (bold, italic, lists, links), cleaned on save like notices, and shown as formatted text on the website. Older plain designations show as before. Migration `2026_12_18_000002_widen_mentor_designation` widens the column from varchar(255) to TEXT (no value changes); until it runs, a designation is limited to 255 characters of HTML.
* Tests: `NoMissingDataTest`, `MentorOrderTest` (designation, admission forms).

## 2026-12-12: Phone lists rebuilt

* `/admin/mobile_info` was a bare column of numbers. It now lists each student with name, student ID, e-mail, mobile, WhatsApp, approved batches and join date, 100 per page.
* Filters: which number (mobile, WhatsApp or both), who (all, enrolled, subscription running, ending in 7 days, ended, pending, owes money, never enrolled), batch, join dates, search, and "Bangladesh mobiles only".
* Reuse: copy every number of the filtered list (one per line or comma-separated), download a CSV (opens in Excel; Bangla kept) or a .txt of numbers for SMS tools, and Call / WhatsApp / Copy on each number. Numbers can be written as 01712345678 or +8801712345678.
* Numbers are cleaned for the lists (spaces, dashes, +88/0088 prefixes) and each is listed once. The stored numbers are not changed. Numbers that are not Bangladesh mobiles are marked "Check".
* Downloads are recorded in the activity log (`phone_list.export`). The old `/admin/whatsapp_info` opens the same page with WhatsApp numbers. Old views `student_info/mobile` and `student_info/whatsapp` removed.
* Test: `PhoneListTest`.

## 2026-12-12: Admission forms with payment and due

* Each form shows its payment (the payment with the form's transaction ID: amount, status, link to it in Payments) and its enrolment in that batch (state, price, paid, due; the due links to Settle, where a discount can also be given).
* Totals of the listed forms: payments approved, payments pending, enrolment price and paid, total due and how many students owe. An enrolment shared by two forms is counted once.
* New filters: payment (approved, pending, rejected, removed, not found) and due (owes, fully paid, no enrolment).
* On the live copy: 734 forms; a payment is found for 703, an enrolment for 635; ৳1,082,594 is due on 252 enrolments.

## 2026-12-12: Payment checks

* New page Payments → Payment checks (`/admin/payment-checks`) to review the payments found in the data check, in five tabs:
  * **Approved twice**: one real transaction ID approved more than once for the same student and amount. Most money first.
  * **Shared by students**: one transaction ID on payments of different students.
  * **Other repeats**: a transaction ID repeated in another way (different amounts, one copy pending or without an amount).
  * **Not linked to an enrolment**: approved payments for a student and batch with no enrolment, with a hint when the student has other enrolments.
  * **Paid more than price**: enrolments whose paid is above the price, with their payments.
* Each item shows the payments, the students, and the enrolment's price, paid and due (linked to Settle).
* "Looks fine" (with a note) moves an item to "Checked". "Remove copy" (Approved twice only) gives the extra copy the existing "removed" status and can also take its amount off the enrolment's paid. It is refused when no other approved copy exists. Both can be undone, and every step is in the activity log.
* Staff names, "offline", "0" and other words typed as transaction IDs are left out: they repeat by design (cash payments).
* On the live copy: 35 approved twice (28 with amounts, ৳121,599; 7 without a recorded amount), 37 shared, 48 other, 178 not linked, 34 overpaid.
* Migration `2026_12_19_000001_create_payment_reviews_table` (new table only). Without it the page still lists everything; the buttons ask for the update.
* Test: `PaymentChecksTest`.

## 2026-12-12: Results by group

* Results (`/admin/student/result`) has tabs: All attempts, By exam, By discipline, By candidate type, By exam type, By batch. Each group shows attempts, students, average and best score (as a share of each exam's marks, so groups mixing exams compare fairly) and passed/failed where the exam records it. A group opens its attempts; an exam also opens its ranked list.
* New filters on both views: batch, discipline, candidate type (Private/Government), exam type, plus the existing student and dates. "Not given" finds attempts without a discipline or candidate type.
* An exam's ranked list has discipline tabs and a Private/Government switch. Inside a discipline it ranks by the discipline mark (`point_1`), as the students' discipline list does.
* By batch, an attempt counts in every batch its exam is given to (shown on the page).
* Found while checking: 50 attempts in 7 exams scored above the exam's total marks (the exam's marks are probably set lower than its questions are worth).
* Test: `ResultGroupsTest`.

## 2026-12-12: Transaction ID must be unique (student payment forms)

* New `App\Support\TransactionId`: `taken()`, `rule()` and `clean()`.
  * A new payment is refused if a live payment already holds the same transaction ID. The comparison ignores case and surrounding spaces.
  * Payments an admin removed (status 2) or rejected (is_approve 2) don't count, so a student can resend an ID after a rejection.
* Applied to:
  * the website payment form (`/student/paidmember`). The student's own row for the same batch, which this form overwrites, is not a clash.
  * the due-payment form (`/student/duePay`).
  * the API `PaymentController@makePayment`. Its routes are commented out in `routes/api.php`, so it isn't live; the check is ready if it returns.
* Saved IDs are trimmed.
* **No unique index and no data change:** older rows already repeat IDs. They are reviewed at `/admin/payment-checks`.
* Test: `tests/Feature/Payments/TransactionIdUniqueTest.php`.
