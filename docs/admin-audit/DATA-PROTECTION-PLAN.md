# Data Protection Plan — Admin Redesign

Applies to every change in the implementation phase. The rules from the brief are restated as checks that can be verified.

## 1. Hard rules

| # | Rule | How it is enforced |
|---|---|---|
| 1 | No `DROP TABLE`, `TRUNCATE`, `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe` | Not used. Any new migration is reviewed for these statements before commit. |
| 2 | No deletion or overwrite of existing records | New migrations only **add** (new tables, nullable columns, indexes). Seeders only insert rows that don't exist yet (`firstOrCreate` by a unique key). |
| 3 | No PK/FK changes, no column removal without an approved plan | Not part of phase 1. Proposed later as separate, opt-in items. |
| 4 | No account or password resets | Login/password code is not touched by the redesign. |
| 5 | Payments, enrolments, submissions, certificates, transactions are never deleted | Redesigned screens offer "block", "reject" or "archive" (status change). Hard delete buttons on these entities are removed from the UI, and the matching routes return 403/405. |
| 6 | Uploaded files are preserved | No file moves or renames. `public/contents` (≈ 101 MB) and `public/uploads` are not touched. Image fields keep their stored paths. |
| 7 | Settings are never reset | `business_settings`, `site_pages`, `menus` and `home_sections` are read and written only through their existing forms. |
| 8 | No unverified bulk updates | Any one-off data fix (e.g. the 198 duplicate enrolment pairs) is delivered as a **dry-run report first**: a read-only SQL that lists the affected rows. Changes are applied only after approval, inside a transaction, with the "before" rows exported to CSV. |
| 9 | Data-loss risk → stop and ask | Applied per change; listed in each roadmap item's "data-loss risk" field. |

## 2. Backup procedure (Stage 8 — before any implementation)

The local machine holds a **copy** of the data. Production is on the server, and the user runs deployments and migrations themselves. So:

**Local (done by Claude, Stage 8):**
1. `mysqldump --single-transaction --routines --triggers --events purebasic > backups/admin-redesign/<date>/purebasic-full.sql` (outside `public/`, git-ignored).
2. Record the row counts of every table in `row-counts-before.txt`.
3. **Restore test**: load the dump into a scratch schema `purebasic_restore_check`, recompute the row counts and diff them against step 2. The backup is reported "verified" **only** if the diff is empty. Then drop the scratch schema (it is a copy created for the test, not production data).
4. `git tag pre-admin-redesign` on the current commit; code rollback = `git checkout` of that tag.
5. Uploaded files: record a file list with sizes and hashes (`find public/contents public/uploads storage/app/public -type f`) so any accidental change is detectable. No copy is needed, because nothing in the plan writes there.

**Production (done by the user before deploying):**
1. Full database dump from the hosting panel or `mysqldump`, as above.
2. Download it and keep it off the server.
3. Archive of `public/contents`, `public/uploads` and `storage/app/public`.
4. Note the deployed commit hash for rollback.

## 3. Personal data handling in the admin UI

* Never render OTPs, passwords, `api_token` or reset tokens in any admin page or export (currently violated; see ADMIN-SECURITY-AUDIT.md).
* Phone/WhatsApp exports stay available to admins but go through a POST with CSRF and are logged.
* Reports and these docs contain no student names, phones, emails, keys or passwords.

## 4. Audit trail (proposed, additive)

New table `admin_activity_log` (id, user_id, action, subject_type, subject_id, before JSON, after JSON, ip, created_at). Written on approve/reject/block, payment confirm, batch create/edit/delete, settings change, and exports. Purely additive migration, no effect on existing tables.

## 5. Rollback

| Change type | Rollback |
|---|---|
| Views / CSS / controllers | Revert the commit or check out the tag. No data impact. |
| New additive migration (index, log table) | `php artisan migrate:rollback --step=1` drops only the new object. |
| Approved data fix | Re-insert from the "before" CSV/SQL exported in the same step. |
