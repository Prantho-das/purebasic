# Admin System Inventory

## 1. Platform

| Item | Value |
|---|---|
| Framework | Laravel 5.7, PHP 7.4 (local); `.htaccess` names `ea-php71/72`, so the production PHP version should be confirmed |
| Database | MySQL 8, 60 tables + 2 views, 115 MB (local copy) |
| Admin UI | Blade, SB Admin template (Bootstrap 4), jQuery, DataTables 1.10, Summernote, SweetAlert2, Chart.js, Livewire (styles/scripts included) |
| Admin auth | Laravel session guard on `users` (2 accounts), `Auth::routes(['register' => false])` |
| Admin roles | none (see ADMIN-SECURITY-AUDIT.md S7) |
| Admin routes | ≈ 200 route lines under `/admin` in `routes/web.php` (lines 260–622) |
| Tests | none |
| Uploads | `public/contents` (≈ 101 MB), `public/uploads`, `storage/app/public` |

## 2. Modules (sidebar order)

| Sidebar item | URL | Controller | Main tables | Auth today |
|---|---|---|---|---|
| Dashboard | `/admin` | `AdminController@index` | batchpackages, batch_students | auth |
| CMS (11 sub-pages) | `/admin/cms`, `/admin/sections`, `/admin/menus`, `/admin/pages`, messages, mentors, reviews, locations, social-media, site-settings, subscribers | `Admin\*`, `MentorController`, `NoticController`, `SubscriberController` | home_sections, menus, site_pages, mentors, locations, socials, business_settings, subscribers, contactuses | auth group |
| Notice | `/admin/all/notice` | `NoticController` | notices, notification_history | auth |
| Student Info (6) | `/admin/student_info`, `mobile_info`, `whatsapp_info`, `student_info_by_id/mobile/name` | `AdminController` | students | auth |
| Enrolled | `/admin/batch_student` | `Admin\BatchStudentController` | batch_students | auth |
| Payment History | `/admin/payment_history` | `Admin\BatchSubscriptionHistoryController` | batch_subscription_history | auth |
| User (2) | `/admin/all/user`, `/admin/create/user` | `UserController` | users | auth |
| Batch (4) | `/admin/addmition/batch`, `batch-categories`, `admission/showbatchduration`, `batchPackage` | `MembershipController`, `Admin\BatchCategoryController`, `BatchpackateController` | memberships, batch_categories, batch_duration, batchpackages | **none** for MembershipController |
| Batch Student (2) | `/admin/batch_student`, `/admin/payment` | `Admin\BatchStudentController`, `Admin\PaymentController` | batch_students, paidmembers | auth |
| Class Information | `/admin/lecture-sheet` | `LectureSheetController` | lecture_sheets, lecture_batches | auth |
| Subject | `/admin/all/subject` | `SubjectController` | categories | auth |
| Chapter | `/admin/chapter/create` | `BannerController` (cp_* methods) | chapters | auth |
| Live Exam List | `/admin/all/model` | `ModeltestController` | modeltests, modeltest_batches, questions, options | auth |
| Question Bank | `/admin/question_bank` | `QuestionBankController` | question_bank_* | auth |
| Add HELP | `/admin/help` | `HelpController` | help | **none** |
| Download | `/admin/books` | `VisitorController` | visitors / books | **none** |
| Gallery | `/admin/all/photos` | `NoticController` | galleries | auth |
| Books | `/admin/all/books` | `BookController` | books | auth |
| Student Summary | `/admin/report/summary` | `MembershipController` | batch_students | **none** |
| Analytics | `/admin/analytics` | `AdminController` | watch_count | auth |
| Banner | `/admin/banner` | `BannerController` | banners | auth |
| (not in menu) | `/admin/result/{id}` | `WebsiteController@admin_point_list` | modeltest_answers | **none** |
| (not in menu) | paid/due member approve/delete | `PaidmemberController` | paidmembers, students | auth |
| (not routed) | — | `Author\*`, `Admin\UserController`, `Admin\PostController`, `Admin\TagController`, `AmaderseraController` | posts, tags | dead code |

## 3. External integrations touched by admin data

| Integration | Where | Note |
|---|---|---|
| bKash tokenized checkout | `BkashController` | writes enrolments + history; see S2/S3 |
| SMS gateway (OTP, approval SMS) | `app/Otp/Otp.php`, `Admin/PaymentController` | token hard-coded (S12) |
| YouTube embeds | lectures, help | raw iframe HTML stored |
| Google Fonts, cdn.datatables.net, jsdelivr | admin layout | third-party requests on every admin page |

## 4. Known dead or broken pieces

* `web.php:465` → missing `BatchStudentController@getBatchStudent`.
* `api.php` webhook → missing `UddoktapayController`.
* `dd()` in two `edit()` methods.
* View `sub_summary_info` broken (definer missing).
* `AdminMiddleware` / `AuthorMiddleware` unregistered.
