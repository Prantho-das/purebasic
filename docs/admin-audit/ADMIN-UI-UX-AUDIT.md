# Admin UI/UX Audit

Based on screenshots of the live screens on the local copy (1440 px wide): dashboard, enrolment list, payment list, batch list, CMS overview, student list. Plus a code review of `layouts/admin.blade.php` and `admin/inc/sidebar.blade.php`.

## 1. Overall verdict

The panel works but is hard to operate. Two visual systems coexist: the new CMS area (clean, consistent) and ~30 legacy screens (SB Admin defaults). Legacy screens have no page titles, no hierarchy, no states, and their actions are scattered. The dashboard doesn't answer any question.

## 2. Navigation (information architecture)

The sidebar has **22 flat top-level entries** with no grouping.

| Problem | Evidence | Fix |
|---|---|---|
| Duplicate destinations | "Enrolled" and "Batch Student › Enroll Student" both go to `/admin/batch_student` | One "Enrolments" item |
| Confusing names | "Download" → `/admin/books`; "Books" → `/admin/all/books`; "Class Information" = lectures; "Live Exam List" = exams; "Add HELP" = help videos; "Batch Package" vs "Admission Batch" | Plain names matching the website: Courses, Lectures, Exams, Help videos, Downloads |
| Three menu items for one search | "Student By Id / Mobile / Name" | One global search box in the top bar |
| No grouping | 22 items in one list | Group by job: **Overview** (Dashboard) · **Students** (Students, Enrolments, Payments, Renewals) · **Courses** (Batches, Packages, Durations, Categories) · **Learning** (Subjects, Chapters, Lectures, Exams, Question bank) · **Website** (CMS, Notices, Banners, Gallery, Books, Help) · **Reports** (Summary, Analytics) · **Settings** (Admins) |
| Empty top-bar search | form is commented out but still rendered | Real global search |
| Logout modal button links to `login.html` | layout | Remove; logout submits the form |
| Admin login redirects to `/home` (the public site) | `LoginController` | redirect to `/admin` |

## 3. Screen-by-screen

| Screen | What the user sees | Issues | Priority |
|---|---|---|---|
| **Dashboard** `/admin` | 74 rows of "Batch – enrolled : N" with three bright blue buttons each; a student's OTP printed at the top | No KPIs, no attention list, "enrolled" includes expired students, 222 identical buttons, OTP exposure | P0 (OTP) / P1 |
| **Enrolments** `/admin/batch_student` | Filter bar + empty table until "Submit" is pressed | Empty by default (no recent-first view); 10 columns with "Subs. Remaining" wrapping; actions are GET links; no status chips; no bulk actions with confirmation | P1 |
| **Payments** `/admin/payment` | Same filter pattern; 13+ columns overflow horizontally; footer "Copyright…" overlaps the table | Horizontal overflow, overlap bug, no amount alignment, no money formatting | P1 |
| **Batches** `/admin/addmition/batch` | Table with Name/Type/Graduation/Duration/Taka/Time/Manage | Free-text prices ("12000 Taka", "12000Taka"), timestamps wrapping on 3 lines, only an edit button (delete is a hidden GET route), no status (active/archived) | P1 |
| **Student list** `/admin/student_info` | ID in 24 px blue link text, columns incl. **Otp** | OTP exposure; two paginators (DataTables inside Laravel pages); oversized IDs; status always "Active" (column carries no information) | P0 (OTP) / P2 |
| **CMS overview** `/admin/cms` | Clean cards, tabs, status chips, edit buttons | Good baseline; accent `#3b5bdb` differs from brand cyan; sidebar still legacy | P3 |

## 4. Cross-cutting issues

| Issue | Rule broken | Fix |
|---|---|---|
| No page titles or breadcrumbs on legacy pages | orientation | Page header component |
| Bright `#007bff` buttons everywhere, all same weight | hierarchy (one primary action per view) | Primary/secondary/ghost/danger buttons |
| Destructive actions without confirmation (or `confirm()` only) | error prevention | Confirm dialog naming the object; POST |
| No empty, loading or error states ("No data available in table") | every state designed | State components |
| Feedback via raw session text; `Session::flush` used for errors logs the admin out | feedback | Toasts; fix flush bug |
| Tables: numbers left-aligned, dates wrap, no tabular figures | data legibility | Table component rules |
| Colour as the only status signal (where status exists) | accessibility | Chip = text + colour + dot |
| Icon buttons (pencil) without labels | accessibility | `aria-label` + `title` |
| Focus outlines are browser default or removed | keyboard use | Focus ring token |
| No responsive behaviour: sidebar fixed at 225 px; tables overflow | mobile use (staff do approve from phones) | Off-canvas sidebar; tables become stacked rows below 768 px |
| Two design systems | consistency | One token set (ADMIN-DESIGN-SYSTEM.md) |

## 5. What to keep

* CMS area patterns: tabs, cards, status chips, sticky save bar, reorder lists.
* Existing routes and URLs (bookmarks and staff habits).
* Phone / WhatsApp list exports (heavily used per the dashboard design); they move into row menus.
