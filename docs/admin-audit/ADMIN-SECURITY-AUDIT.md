# Admin Security Audit (read-only)

Method: code review of routes, middleware, admin controllers and views; HTTP checks on the local copy (GET only, no destructive route called); database reads. Secret values are deliberately **not** reproduced. Where a secret exists, only its file location is given.

Severity: **P0** = exploitable now, money/data/account takeover · **P1** = serious, fix in the first sprint · **P2** = important hardening · **P3** = hygiene.

Each finding lists: evidence · impact · fix · files · DB impact · data-loss risk · test · rollback.

---

## P0

### S1. Admin routes with no authentication
* **Evidence:** HTTP checks as a guest:
  * `MembershipController` (`/admin/addmition/batch*`, batch duration CRUD, `/admin/report/summary` + its data POST) has no `auth`. `GET /admin/addmition/batch/delete/{id}` runs `Membership::where('id',$id)->delete()`.
  * `HelpController` (`/admin/help*`) and `VisitorController` (`/admin/books*`) have no `auth`.
  * `WebsiteController@admin_point_list` (`/admin/result/{id}`) returns exam results publicly (200).
  * `/adminOtp` shows a student's live OTP publicly.
  * Listing pages return 500 for guests (the layout crashes on `Auth::user()`), but store/delete actions run because the controller code executes before the view.
* **Impact:** anyone on the internet can delete batches (which orphans enrolments and payments), edit pricing durations, read reports and results, and log in as a student.
* **Fix:** wrap all `/admin` routes in one group `['auth','admin']` (S6); remove `/adminOtp`; turn the delete into a POST.
* **Files:** `routes/web.php` 25, 413, 499–537. **DB impact:** none. **Data-loss risk:** none (removing access). **Test:** generated "guest gets 302 on every /admin route" test. **Rollback:** revert the routes file.

### S2. bKash: price and student are taken from the client and never checked
* **Evidence:** `website/membership.blade.php:20` posts `payerReference = "{studentId}_bdId_{bd_id}_{bd_fee}"` as a form value. `BkashController.php:81-92` uses `$referenceArray[3]` as the amount sent to bKash. The callback (`:160-197`) grants the plan from `bd_id`, records `paid` = whatever was paid, and sets `enroll_status = 1` without comparing the amount to `bd_fee`. The student id also comes from the reference, not the session. `/bkash-create` and `/bkash-callback` need no login. The same pattern appears in `case_subscription.blade.php:17`.
* **Impact:** any course can be bought for 1 BDT, or for another student. Admin reports then show underpaid students as active.
* **Fix:** build the reference on the server; read `bd_fee` from `batch_duration`; bind the student to `session('id')`; in the callback, require amount == fee and a stored payment id that matches.
* **Scope note:** this is the payment flow, not the admin UI. It is reported because it writes the enrolment and payment data the admin panel manages. Fixing it needs the owner's go-ahead.
* **DB impact:** none (optional new column for the payment id: additive). **Data-loss risk:** none. **Test:** tampered reference → no enrolment. **Rollback:** revert the controller.

### S3. bKash callback replay; TLS verification disabled
* **Evidence:** `BkashController.php:147-156` falls back to `queryPayment`, which reports "Completed" for an old payment id. `:189-197` does `updateOrInsert` and inserts history with no uniqueness on `trxID`. `:47-48` sets `CURLOPT_SSL_VERIFYPEER/HOST = FALSE`.
* **Impact:** replaying a callback extends a subscription and inflates revenue history. Gateway traffic can be intercepted.
* **Fix:** unique `trxID`, reject repeats, enable certificate checks, use a transaction.
* **DB impact:** additive unique index on a new or existing column. **Test:** a second callback with the same id leaves no change.

### S4. Live OTPs displayed in the admin panel
* **Evidence:** `admin/student_info/all.blade.php` renders an `Otp` column (visible in screenshot `ad-stinfo`). The dashboard (`AdminController.php:44` → `admin/index.blade.php:21`) prints student 3074's OTP as "Admin : …".
* **Impact:** any admin, or anyone who gets an admin session (S1, S5, S7), can log in as any student. A hard-coded backdoor account lives on the dashboard.
* **Fix:** remove the column and the dashboard line. If support staff need to help a student log in, add a logged "resend OTP" action instead.
* **DB impact:** none. **Rollback:** revert views.

### S5. Student profile update: edit any student + upload any file type (student side, critical)
* **Evidence:** `StudentController.php:375-405` (`/student/profile/update`) uses `$request->id` with no ownership check, then saves the upload with `getClientOriginalExtension()` into `public/uploads/user/`. There is no `.htaccess` in `public/uploads` to block PHP.
* **Impact:** any logged-in student can overwrite another student's profile, or upload a `.php` file and run code on the server (full compromise, including the admin panel and the database).
* **Fix:** use `session('id')`; validate `mimes:jpg,jpeg,png,webp|max:2048`; name the file from the detected MIME; add a no-PHP rule to `public/uploads`.
* **Scope note:** student-side code; reported because it compromises the whole system. Needs explicit approval, since the brief restricts phase 1 to the admin panel.

### S6. Full database dump committed to git
* **Evidence:** `database/purebasic_before_modeltest.sql` (≈ 56 MB) has been tracked since the first commit. It contains student names, mobiles, password hashes (md5), OTPs, API tokens and the admin `users` table. Repo visibility could not be checked from this machine.
* **Impact:** anyone with repo access (or everyone, if the repo is or was public) holds the student database and can crack md5 passwords offline.
* **Fix:** remove it from the repo and rewrite history (owner decision, since this rewrites shared history); rotate admin passwords and SMS/API keys; consider forcing student password resets.
* **Data-loss risk:** none for the live system. A history rewrite affects other clones, so the owner must decide.

---

## P1

| # | Finding | Evidence | Fix |
|---|---|---|---|
| S7 | **No admin roles.** Every `users` row is a full super-admin; `AdminMiddleware` is unregistered and would crash (`users` has no role column); no gates or policies. Any admin can create or delete admins over GET (`web.php:531,533`). | `Kernel.php`, `AdminMiddleware.php:19`, `AuthServiceProvider.php` | Additive `users.role` (default `admin` for the 2 existing rows), register `admin` middleware, roles: super-admin / staff / content editor |
| S8 | **State-changing GET routes** (~30): student delete, payment approve/reject, enrol approve/reject/activate, OTP toggle, admin user delete, all content deletes. With `same_site => null` they can be triggered cross-site (an image tag in a page an admin opens). | `web.php` 277-278, 300, 314-558; `config/session.php:197` | POST/DELETE + CSRF + confirm dialog; `same_site = lax` |
| S9 | **Self-approval via CSRF**: a student submits a manual payment, then makes an admin load `/admin/payment/approval/{id}`; the typed amount is added to `paid` and the enrolment is activated. | `Admin/PaymentController.php:109-206` | S8 fix + server checks |
| S10 | **Upload handling** keeps the client extension inside `public/` with no or weak validation in ~10 admin controllers; `image` rule + original extension lets a polyglot be saved as `.php`; SVG logos allowed (stored XSS). | `PaidmemberController:130`, `UserController:60`, `BatchpackateController:60,125`, `NoticController:39,211`, `LectureSheetController:99,189`, `BookController:27`, `MentorController:108`, `Admin/AdminController:198` | One shared upload helper: MIME whitelist, random name, extension from MIME, block PHP in upload dirs |
| S11 | **Passwords and OTPs:** student passwords unsalted md5 (8 call sites); OTPs stored in plain text without expiry. | `StudentController:61,101,263…`, `AdminController:219` | `Hash::make` + upgrade on next login (no reset needed); hashed OTP with expiry. Student-side, needs approval |
| S12 | **Hard-coded secrets in source** (SMS gateway token, an API key). Values withheld. | `app/Otp/Otp.php:32`, `app/Http/Middleware/ApiAuthMiddleware.php:19` | Move to `.env`, rotate |
| S13 | **`hasActiveSubscription` assignment bug** (`=` instead of `==`) wipes `subscription_start` on approval. | `Admin/PaymentController.php:210` | `is_null()` comparisons |
| S14 | **Subscription edit** overwrites money fields, no validation, records the student id as `created_by`, no transaction. | `AdminController.php:252-290` | Validate, add to `paid` instead of replacing, `Auth::id()`, transaction |
| S15 | **No audit log** of any admin action. | no logging in `app/` | `admin_activity_log` (DATA-PROTECTION-PLAN.md §4) |

## P2

| # | Finding | Evidence |
|---|---|---|
| S16 | Payment approval race (no lock/transaction); rejected payments can be approved; a second legacy approval path crashes on a missing row | `Admin/PaymentController:120-184`, `PaidmemberController:25-45` |
| S17 | Stored XSS through admin-entered video embed and raw HTML fields rendered with `{!! !!}`; menu `custom_url` accepts `javascript:` | `LectureSheetController:86,167`, `user/lecture_video.blade.php:500`, `Admin/MenuController:191,237` |
| S18 | `regexp` with user input in student search (errors, slow patterns) | `AdminController.php:468,484` |
| S19 | `dd()` left in `edit()` of two resource controllers; `Session::flush()` used as "flash error", which logs the admin out; route to a missing method | `Admin/BatchStudentController:232`, `Admin/BatchSubscriptionHistoryController:242`, `AdminController:190…`, `web.php:465` |
| S20 | Session cookie not `secure` by default; `same_site` null; no admin 2FA or lockout beyond Laravel's 5/min | `config/session.php:169,197` |
| S21 | Weak validation on user profile, batch package (validation commented out; update nulls `cover_image` when no file is sent), lecture, chapter price | see controllers in the agent notes |
| S22 | `.htaccess` selects `ea-php71/72` while code uses PHP 7.4 arrow functions; if production is on 7.1/7.2, `AdminController` fails to parse | `.htaccess`, `AdminController.php:623,631` |

## P3

* `$guarded = []` on `Student`, `Subscriber`, `BusinessSetting` (not exploitable today; fragile).
* CSV export doesn't neutralise leading `= + - @` (formula injection) in `SubscriberController@export`.
* The API webhook route points at a missing class (500); `ApiTokenMiddleware` has an `api_test=true` bypass if the API is re-enabled.
* Logout modal links to `login.html`.

## Checked and fine

* No SQL injection found in admin code: raw expressions use constants.
* `VerifyCsrfToken::$except` is empty.
* Student-supplied data in admin views is escaped with `{{ }}`.
* Admin registration is disabled (`Auth::routes(['register' => false])`).
