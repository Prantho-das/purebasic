# Admin Dashboard Design (proposed)

Status: **proposal, not implemented.**

## 1. What the dashboard is today

`AdminController@index` → `resources/views/admin/index.blade.php`.

* A flat list of every batch package (74 rows) with "enrolled : N" and three blue buttons each (Show List / Phone List / WhatsApp List).
* No totals, no trend, nothing that says what needs attention.
* **It prints a live OTP**: `$otp = Student::where('id', 3074)->value('otp')` is rendered as `Admin : {{$otp}}`. One account's login code is shown to anyone who can open `/admin` (see ADMIN-SECURITY-AUDIT.md, P0).
* Counts only `enroll_status = 1` rows. 1 574 of 1 623 approved rows have an expired `subscription_end`, so "enrolled" mostly counts past students, and the label doesn't say so.

## 2. The question

> **"Does anything need an admin's action today, and is enrolment healthy?"**

Reader: the 1–2 office staff who approve enrolments and confirm bKash/manual payments.

## 3. Numbers that answer it (all from existing tables, no new data)

| # | Number | Source (read-only query) | Baseline | Problem rule | Action |
|---|---|---|---|---|---|
| 1 | **Pending approvals** | `batch_students where enroll_status = 0` | oldest waiting (days) | any request waiting > 2 days | "Review" → filtered enrolment list |
| 2 | **Active subscriptions** | `enroll_status = 1 and (subscription_end is null or subscription_end >= now())` | same day last month | — | → student list filtered "active" |
| 3 | **New enrolments, 30 d** | `batch_students.created_at` in last 30 d | previous 30 d | down > 30 % on a base ≥ 20 | → enrolment list by date |
| 4 | **Collected, 30 d (৳)** | `sum(paid)` from `batch_students` + `batch_subscription_history` created in last 30 d | previous 30 d | — | → payment list |
| 5 | **Outstanding due (৳)** | `sum(payable - paid) where payable > paid and enroll_status = 1` | count of students | — | → payment list "due" |
| 6 | **Expiring in 7 d** | `enroll_status = 1 and subscription_end between now() and now()+7d` | — | > 0 | → list for renewal follow-up |

The exact revenue definition (which column is the money received; how `batch_subscription_history` and `paidmembers` relate to `batch_students`) **must be confirmed with the owner** before the money tiles ship. Until confirmed, tiles 4–5 are hidden rather than shown with a guess (rule: never invent statistics).

## 4. Layout ("Monitor" layout)

```
┌ Dashboard ─────────────────────────────── [Last 30 days ▾] ● Updated 10:42 ┐
│ [Pending 12 ⚠ oldest 4 d] [Active 1 623] [New 30d 87 ▲ vs 64] [Expiring 7d 9]│
├──────────────────────────────────────────────┬────────────────────────────────┤
│ Enrolments per day, 90 d (bars, prev period │ Needs action                   │
│ dashed)                                      │ • 12 pending approvals  Review │
│                                              │ • 9 expiring this week   View  │
│                                              │ • 3 duplicate enrolments View  │
├──────────────────────────────────────────────┴────────────────────────────────┤
│ Batches — active only          Name · Active · Pending · New 30d · share bar  │
│ (sortable table, replaces today's button list; Phone/WhatsApp export in a     │
│  row menu)                                                                     │
└────────────────────────────────────────────────────────────────────────────────┘
```

* KPI row and "Needs action" fit above the fold at 1366 × 768.
* Batch table lists only batches with active or pending rows by default; a toggle shows all 74.
* Phone / WhatsApp exports stay one click away, in each row's menu.

## 5. Rules applied (dashboard-design skill)

* Colour follows the entity: people/enrolment = brand cyan `--ad-people`, money = teal `--ad-money`; amber only on the pending/expiring problem; red only for blocked/rejected.
* Every headline number has one baseline; deltas on a base < 5 show "was N" in grey, not a red percentage.
* Tabular figures, right-aligned; ৳ amounts shown compact on cards (৳1.2M), exact in the tooltip.
* Wordless: no sentences on the dashboard outside tooltips and empty states.
* No count-up animation; numbers are final on load.
* States: loading skeleton, empty ("No pending approvals" with a check), error (panel-level, rest of page still works), stale (data older than the page load gets a grey "updated" pill).

## 6. Performance and caching

* Every number is a single grouped query on indexed columns (index plan in ADMIN-PERFORMANCE-AUDIT.md). Target < 150 ms total for the page at current volume (≈ 6 k enrolment rows).
* **No caching of money or approval counts** (per the brief: no stale financial/permission data). If ever needed, cache only the 90-day chart for ≤ 60 s.

## 7. Acceptance checks

* A fixture with known rows (2 pending, one 5 days old; 1 expiring in 3 d; 1 duplicate) gives exactly those numbers on screen.
* Each tile's number equals the row count of the list it links to.
* No OTP, password, token or full phone number appears in the dashboard HTML.
* Screenshots at 1440, 1024 and 390 px reviewed before sign-off.
