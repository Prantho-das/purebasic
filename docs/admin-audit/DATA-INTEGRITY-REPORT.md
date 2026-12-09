# Data Integrity Report

Counts come from read-only queries on the local copy. Example row ids are given so each finding can be checked. No student names or contacts appear here. **Nothing has been changed.** Every fix below is a proposal that needs approval and starts with a dry-run listing.

## 1. Orphans (child row whose parent no longer exists)

| Child → parent | Orphans | Example ids | Likely cause |
|---|---|---|---|
| batch_students → students | 62 | 2191, 2226, 2295 | student hard-deleted |
| batch_students → memberships | 4 | 2611, 7063 | batches 12 and 53 hard-deleted |
| paidmembers → students | 117 | 159, 176, 306 | student hard-deleted |
| paidmembers → memberships | 5 | 3077–3081 | batch 53 deleted |
| lecture_batches → lecture_sheets | 257 | 17, 128, 159 | lecture deleted, links kept |
| modeltest_batches → modeltests | 139 | 3, 11, 119 | exam deleted |
| questions → modeltests | 71 | — | exam deleted |
| options → questions | 4 054 | — | question deleted |
| modeltest_answers → students / modeltests | 455 / 34 | 69, 1286 | |
| modeltest_answer_details → modeltest_answers | **272 017** | — | answers deleted, details kept (≈ 15 % of the largest table) |
| attent_modeltests → students / modeltests | 262 / 54 | | |
| lecture_sheets → categories (cat_id) | 235 | 2, 3, 6 | |
| watch_count → students / lectures | 27 / 176 | | |

**Impact:** orphans don't break the admin screens today, because most queries start from the parent. They do inflate table size and slow scans, and they make "student history" incomplete. **Proposal:** keep them (deleting is irreversible and they may be historical evidence). Fix the cause instead: stop hard deletes (P1). Archiving the 272 k orphan answer details is an optional later item.

## 2. Duplicates

| Set | Groups | Surplus rows | Note |
|---|---|---|---|
| batch_students (student, batch) | 198 | 300 | up to 8 copies of one pair; enrolment code before commit a0c3b51 created new rows on re-enrol |
| paidmembers (student, batch) | 388 | 651 | repeated payment submissions |
| modeltest_answers (student, exam) | 848 | — | possibly legitimate re-attempts; confirm with owner |
| watch_count (user, lecture, batch) | 548 | — | progress tracker writes duplicates |
| lecture_batches (lecture, batch) | 7 | — | same lecture linked twice |
| students by mobile (exact) | 101 | 246 rows | 267 groups / 641 rows after normalising to the last 10 digits |
| students by email | 231 | 496 rows | |

**Impact:** admin lists show the same student several times. Counts on the dashboard can double-count unless they use `COUNT(DISTINCT student_id)`. Login by mobile can match the wrong account. **Proposal:** the dashboard uses distinct counts (no data change). A "possible duplicates" admin report lets staff review and merge by hand. Automatic merging is **not** proposed.

## 3. Business-rule inconsistencies

| Finding | Count | Example ids |
|---|---|---|
| Payment approved (`paidmembers.is_approve = 1`) with no enrolment row | 181 | 159, 454, 496 |
| Payment approved but `approved_at` NULL | 25 | |
| Enrolment approved with paid < payable | 364 | 4162, 6745 |
| Enrolment with paid > payable | 34 | 2716, 6424 |
| Approved enrolment with NULL `subscription_end` | 3 (56 of status 1 incl. legacy) | |
| subscription_end before subscription_start | 1 | 10203 |
| `subscription_start = '0000-00-00'` | 605 | |
| `paidmembers.amount ≤ 0` / NULL | 118 / 901 | 1400, 1531 |
| `paidmembers.transaction` holds names, not transaction ids ("offline", staff names) | 1 492 rows in 295 groups | |
| `batchpackages.fild_7` holds free text instead of a batch id | 28 rows; 2 affect batches with enrolled students (bp 37 / batch 48, bp 39 / batch 50) | |
| `memberships.ammount` not numeric | 53 of 88 | |

**Impact:** money totals built on these columns are unreliable. That is why ADMIN-DASHBOARD-DESIGN.md hides money tiles until the owner confirms which column is the truth. The free-text `fild_7` on batch 48 means its students may get the wrong lecture set (cast to root 0); this needs a manual check by the owner.

## 4. Student account data quality

| Finding | Count |
|---|---|
| Empty mobile | 87 |
| Mobile with characters other than digits/`+` | 104 |
| Empty email | 1 516 |
| No password set | 1 601 (OTP-only logins) |
| Password stored as unsalted md5 | 3 582 (all set passwords) |
| `created_at` NULL | 4 675 |
| `birth` not a date | 1 547 |

## 5. Recommended handling (all need approval)

| # | Action | Data change? | Priority |
|---|---|---|---|
| 1 | Stop creating new orphans: soft "archive/block" instead of hard delete for students, enrolments, payments, batches, exams | No (code only) | P1 |
| 2 | Stop creating duplicates: re-enrol updates the latest row (done in a0c3b51); add the same guard to admin "enroll student" and to payment submission | No | P1 |
| 3 | Dashboard and lists use distinct counts and show "duplicate" chips | No | P1 |
| 4 | Read-only "Data health" admin page listing sections 1–3 with links | No | P2 |
| 5 | Fix `fild_7` free text on bp 37 and bp 39 by hand after the owner confirms the root batch | Yes, 2 rows, owner-approved | P2 |
| 6 | Normalise zero dates to NULL (605 rows) | Yes, dry-run + backup first | P3 |
| 7 | Duplicate enrolment merge | Yes, manual per case only | P3 |
| 8 | Money/date column type migrations | Yes, separate approved plan | P3 |
