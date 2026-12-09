# Admin Architecture

## 1. Today

```
Browser ──► routes/web.php (≈200 admin lines, mixed GET/POST, 3 different protection styles)
              │
              ├─ constructor $this->middleware('auth')   (most legacy controllers)
              ├─ Route::group(['auth'])                  (CMS, locations: lines 578, 590)
              └─ nothing                                 (Membership, Help, Visitor, results, adminOtp)
              ▼
         Controllers (fat: validation, queries, business rules, SMS, file IO in one method)
              │  Eloquent models with partly wrong relations + raw DB::table
              ▼
         MySQL (no FKs, hard deletes)
              ▲
         Blade views (layouts/admin + SB Admin) — some views run their own queries
```

Characteristics:

* **No authorisation layer**: authentication only; every admin can do everything.
* **Business rules are duplicated**: enrolment approval exists in `Admin\PaymentController@approval`, `PaidmemberController@approveMember`, `Admin\BatchStudentController` approve, and `BkashController` callback. Each has different logic.
* **Controllers named after history**, not domain: `BannerController` manages chapters; `NoticController` manages reviews, news, gallery; `VisitorController` manages downloads; `MembershipController` = batches.
* **Two UI systems**: SB Admin legacy and `admin/inc/cms-*` partials.
* **Client-side tables** (DataTables) over unbounded server queries.

## 2. Target (phase 1: no rewrite, no route changes visible to staff)

```
routes/web.php
  Route::prefix('admin')->middleware(['auth','admin'])->group(...)   ← one gate for all admin routes
      GET  = read only
      POST/PATCH/DELETE = state changes (CSRF + confirm)

app/Http/Middleware/AdminMiddleware   (registered; checks users.role)
app/Policies/*                        (later: per-module rights for staff vs super-admin)

app/Services/Admin/
  EnrolmentService   approve / reject / block / renew   (single source of truth, transactions, audit log)
  PaymentService     approve / reject                   (lockForUpdate, amount checks)
  UploadService      validated, random-named uploads
  ActivityLogger     writes admin_activity_log

Controllers       thin: validate (FormRequest) → service → redirect with toast
Views             layouts/admin (new shell) + resources/views/admin/components/*
                  (page-header, filter-bar, table, chip, kpi, confirm, empty-state)
CSS               public/contents/admin/css/admin.css  (--ad-* tokens; --cms-* aliased)
```

Principles:

1. **Same URLs, same controller entry points**: staff bookmarks keep working; the change is reviewable screen by screen.
2. **Additive DB changes only** in phase 1: `users.role`, `admin_activity_log`, indexes.
3. **One path per business action**: old duplicate paths become thin wrappers around the service, then are removed from the menu.
4. **Server decides**: permission, amounts and state transitions are checked server-side even when the UI hides the button.
