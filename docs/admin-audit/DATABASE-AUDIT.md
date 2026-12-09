# Database Audit (read-only)

Source: local Laragon copy of `purebasic`, MySQL 8.0.30. Only `SELECT`, `SHOW`, `EXPLAIN` and `information_schema` queries were run. No credentials are recorded here. The local copy's newest enrolment row is dated 2026-04-25, so production counts will be higher.

## 1. Summary

| Item | Value |
|---|---|
| Size | 115.3 MB, 60 base tables + 2 views |
| Engine | InnoDB everywhere |
| Declared foreign keys | **2** (both self-references: `batch_categories.parent_id`, `menus.parent_id`) |
| Soft deletes | **none** (no `deleted_at` column anywhere) |
| Schema under migrations | 15 migration files; the rest was imported from SQL |
| Admin accounts (`users`) | 2; no role column; `roles` table exists but is empty and unused |
| Largest table | `modeltest_answer_details` 1.79 M rows, 80.6 MB (70 % of the DB), **PK only** |

Migrations `2026_12_09_000001`–`000004` are already applied on the local copy (`contactuses.id` AUTO_INCREMENT, `batch_students(batch_id, enroll_status)` index). Whether they are applied on production is unknown; the user runs production migrations.

## 2. Table inventory (main tables)

| Table | Rows | Notes |
|---|---|---|
| modeltest_answer_details | 1 787 857 | utf8mb3; PK only |
| watch_count | 219 590 | id columns are varchar(10); PK only |
| options | 86 824 | PK only |
| modeltest_answers | 18 898 | utf8mb3; PK only |
| questions | 16 693 | PK only |
| attent_modeltests | 16 230 | PK only |
| lecture_batches | 15 992 | indexes on lecture_id, membershipe_id |
| batch_students | 5 975 | enrolments; index (batch_id, enroll_status) |
| students | 5 183 | UNIQUE(api_token) only |
| lecture_sheets | 4 752 | PK only |
| paidmembers | 3 760 | payment submissions; PK only |
| batch_subscription_history | 2 785 | renewals |
| notification_history | 2 216 | |
| modeltest_batches | 1 056 | |
| admission | 734 | |
| modeltests | 485 | |
| memberships | 88 | "batches" |
| batch_duration | 78 | PK is `bd_id` |
| batchpackages | 74 | public batch cards; 1:1 with memberships via `batch_id` |

Other tables are small CMS/config tables (menus 33, notices 71, home_sections 10, site_pages 1, etc.).

Structural defects:

* No primary key: `password_resets`, `post_visitor`, `roles`, `socials`, `tags`.
* `id` without AUTO_INCREMENT: `ads`, `category_post`, `comments`, `modelexams`, `post_tag` (all empty today; inserts would fail or collide).
* Views: `mobile` (= `select mobile from students`, apparently stray). `sub_summary_info` is **broken**: its definer user does not exist (ERROR 1449 on select), and its body is a placeholder.
* Mixed charsets: utf8mb3 (`modeltest_answers*`), latin1 (`banners`, `help.batch_id`), the rest utf8mb4.

## 3. Index findings (EXPLAIN-confirmed full scans)

| Query pattern | Table scan | Proposed index |
|---|---|---|
| answer details by answer | 1.78 M rows | `modeltest_answer_details(modeltest_answer_id)` |
| watch progress by user + lecture | 220 K rows | `watch_count(user_id, lecture_id)` |
| payments by student | 3.7 K rows | `paidmembers(student_id, batch_id)`, `paidmembers(is_approve)` |
| login / lookup by mobile, email | 5.2 K rows | `students(mobile)`, `students(email)` (non-unique; duplicates exist) |
| enrolments by student | 6 K rows | `batch_students(student_id, batch_id)` |
| root batch lookup | 74 rows (constant) | `batchpackages(batch_id)` |
| exam data | — | `options(question_id)`, `questions(modeltest_id)`, `modeltest_answers(student_id, modeltest_id)`, `attent_modeltests(student_id, modeltest_id)` |
| lecture lists | — | `lecture_sheets(cp_id)`, `lecture_sheets(cat_id)`, `chapters(cat_id)` |

Adding a secondary index is additive and reversible (`DROP INDEX`). On `modeltest_answer_details` it will take noticeable time and disk space. Run it off-peak; MySQL 8 builds it online (`ALGORITHM=INPLACE, LOCK=NONE`).

## 4. Column-type findings

| Issue | Where | Risk |
|---|---|---|
| Money as free text | `memberships.ammount` (53 of 88 non-numeric, e.g. "5000 Taka"), all `orders` columns TEXT | cannot sum or validate |
| Money as DOUBLE/FLOAT | `batch_students.fees/payable/paid`, `batch_subscription_history.*`, `paidmembers.amount`, `categories.price`, `chapters.price` | rounding drift in totals |
| Dates as varchar | `students.birth` (1 547 non-ISO), `lecture_sheets.date_time` (dd/mm/yyyy) | sorting and filtering wrong |
| Ids as varchar | `watch_count.*_id`, `chapters.cat_id`, `students.batch_id`, `batchpackages.fild_7` | silent casts; `fild_7` holds marketing text on 28 rows |
| Zero dates | `batch_students.subscription_start = '0000-00-00'` on 605 rows | breaks under strict mode, Carbon errors |
| Flags as strings | `students.status`, `lecture_sheets.isExam`, `modeltest_answers.pass_status` | |
| NOT NULL without default | `paidmembers.transaction`, `memberships.plan`, `admission.*`, `orders.*` … | forces dummy values |
| Unsalted md5 passwords | `students.password` (all 3 582 set passwords) | see ADMIN-SECURITY-AUDIT.md (student side; reported, out of admin scope) |

**Phase 1 changes none of these.** Type changes alter existing data and fall under the brief's "approved migration plan" rule. They are listed in IMPLEMENTATION-ROADMAP.md as later, opt-in items, each with a dry-run.

## 5. Model/relationship defects found in code

* `Batchpackage::belongsTo(Membership)` defaults to a `membership_id` column that doesn't exist.
* `BatchStudent` and `BatchSubscriptionHistory` → `belongsTo('App\batch_duration', 'bd_batch_id')`: the class doesn't exist, and the column is `bd_id`.
* `Modeltest_answer::hasMany(Student, 'id', 'student_id')` is inverted.
* `QuestionBankController` lines 259–260 delete `Question`/`Option` by a `question_bank_id` column that doesn't exist on those tables.
* `Membership` delete (`MembershipController:103`) hard-deletes a batch and leaves its enrolments, payments and lecture links orphaned. This has already happened for batches 12 and 53.

## 6. Hard deletes reachable from the admin panel

Every admin delete is a hard `->delete()`. The ones on high-value entities:

| Controller:line | Deletes | Cascade risk |
|---|---|---|
| `AdminController:65-66` | Student + their paidmembers | payment history lost |
| `PaidmemberController:51-52` | Paidmember **and the Student** | student account lost |
| `MembershipController:103` | Batch (GET route, **no auth**) | orphans everything |
| `ModeltestController:404` | Exam | answers/attempts orphaned |
| `LectureSheetController:249` | Lecture | watch history orphaned |
| `NoticController:371,385` | `notification_history` (table-wide) | |
| `StudentController:1161` | `posts` (table-wide) | |

Proposal: replace these with status changes or archive for students, enrolments, payments, batches and exams (DATA-PROTECTION-PLAN.md §1 rule 5).
