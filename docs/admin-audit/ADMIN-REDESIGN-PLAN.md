# Admin Redesign Plan

Scope: **admin panel only** (`/admin/*`, `layouts/admin`, admin views and controllers). Student and instructor areas and the public site are untouched, with two exceptions flagged for separate approval: the bKash flow (S2/S3) and the student profile upload (S5). They are critical, but they live outside the admin panel.

## 1. Goals

1. **Safe**: every admin route behind login + admin role; state changes POST-only with confirmation; audit log.
2. **Correct**: one code path per business action (approve, reject, renew, pay); no double counting; no hard deletes of money or enrolment data.
3. **Fast to operate**: staff find a student in one search; pending work is on the dashboard; lists page on the server.
4. **One look**: brand-aligned design system across legacy and CMS screens.

## 2. New navigation

```
Overview      Dashboard
Students      Students · Enrolments · Payments · Renewals (history)
Courses       Batches · Packages · Durations · Categories
Learning      Subjects · Chapters · Lectures · Exams · Question bank · Results
Website       CMS (existing tabs) · Notices · Banners · Gallery · Books · Downloads · Help videos
Reports       Student summary · Analytics
Settings      Admin users · Activity log
```

* Top bar: global student search (ID / mobile / name), user menu, "View site".
* All existing URLs keep working; the menu only re-labels and groups them.
* Pages reachable only by URL (Paid members, Due members, old student list, News, Jobs, Anytime exams) are reviewed with the owner: keep → add to the menu; retire → redirect to the replacement.

## 3. Screen plan

| Screen | Today | Redesign |
|---|---|---|
| Dashboard | batch list + OTP | KPI row, "needs action" list, enrolment trend, active-batch table (ADMIN-DASHBOARD-DESIGN.md) |
| Students | 6 pages, two paginators, OTP column | one list: server search + filters, status chips, row → **student drawer** (profile, enrolments, payments, exam history, actions) |
| Enrolments | empty until "Submit", N+1, GET actions | defaults to "Pending, newest first"; filters in the URL; approve/reject/block via POST + confirm; bulk approve with a typed confirmation; CSV export (server) |
| Payments | 13+ columns overflow, footer overlap | money-first table: date, student, batch, amount (right-aligned ৳), method/trx, status chip; approve through `PaymentService` |
| Renewals (history) | year/month/day selects | date-range picker, totals row, export |
| Batches / Packages / Durations | three separate lists, free-text prices | Batch page with tabs: details · package card · durations & fees · lectures · students; validation on numbers; root batch as a dropdown; **archive** instead of delete |
| Lectures, Subjects, Chapters, Exams, Question bank | assorted legacy forms | shared list/form components; fix broken edits and missing methods; validation |
| CMS | already redesigned | adopt the new tokens and shell only |
| Admin users | no roles, GET delete | roles (super-admin / staff / content), cannot delete yourself or the last super-admin |
| Activity log | none | read-only list with filters |

## 4. Shared building blocks

`resources/views/admin/components/`: `page-header`, `filter-bar`, `table`, `chip`, `kpi`, `empty-state`, `confirm-dialog`, `toast`, `drawer`, `form-field`.
`public/contents/admin/css/admin.css` + `admin.js` (confirm dialogs, toasts, drawer, filters).

## 5. What will not change in phase 1

* Database column types, existing data, primary or foreign keys.
* Public site, student dashboard, class pages, exam-taking pages.
* URLs of existing admin pages.
* Business rules, except bug fixes listed in ADMIN-FUNCTIONAL-AUDIT.md (each one called out in the changelog).

## 6. Open decisions for the owner

1. Approve fixing the out-of-scope critical items S2/S3 (bKash) and S5 (profile upload) in this phase?
2. Remove the 56 MB SQL dump from the git history (rewrites history) and rotate keys?
3. Which column is the truth for money received (`batch_students.paid`, `paidmembers.amount`, `batch_subscription_history.paid`)? This is needed before money tiles appear on the dashboard.
4. Roles: is "super-admin + staff" enough, or is a content-only editor needed?
5. Retire or keep: Paid members (old), Due members, News, Jobs, Anytime exams, old student list.
6. Root batch for bp 37 (batch 48) and bp 39 (batch 50), whose `fild_7` holds free text.
7. Production PHP version (`.htaccess` says 7.1/7.2; code needs 7.4).
