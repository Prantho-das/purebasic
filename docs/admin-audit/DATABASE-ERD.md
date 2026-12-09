# Database ERD (as found)

Only two foreign keys are declared in MySQL. Every other line below is an **implicit** relationship taken from model code and column names, with the orphan count measured on the local copy.

```mermaid
erDiagram
    students ||--o{ batch_students : "student_id (62 orphans)"
    memberships ||--o{ batch_students : "batch_id (4 orphans)"
    batch_duration |o--o{ batch_students : "bd_id"
    students ||--o{ batch_subscription_history : "student_id (23 orphans)"
    memberships ||--o{ batch_subscription_history : "batch_id (1)"
    students ||--o{ paidmembers : "student_id (117 orphans)"
    memberships ||--o{ paidmembers : "batch_id (5)"
    memberships ||--|| batchpackages : "batchpackages.batch_id (1:1)"
    batchpackages }o--o| memberships : "fild_7 = root batch (varchar, mixed)"
    batch_categories |o--o{ batch_categories : "parent_id FK"

    categories ||--o{ chapters : "cat_id varchar"
    chapters ||--o{ lecture_sheets : "cp_id (9 orphans)"
    categories ||--o{ lecture_sheets : "cat_id (235 orphans)"
    lecture_sheets ||--o{ lecture_batches : "lecture_id (257 orphans)"
    memberships ||--o{ lecture_batches : "membershipe_id (3)"

    modeltests ||--o{ modeltest_batches : "modeltest_id (139 orphans)"
    memberships ||--o{ modeltest_batches : "membershipe_id (1)"
    modeltests ||--o{ questions : "modeltest_id (71 orphans)"
    questions ||--o{ options : "question_id (4054 orphans)"
    students ||--o{ modeltest_answers : "student_id (455)"
    modeltests ||--o{ modeltest_answers : "modeltest_id (34)"
    modeltest_answers ||--o{ modeltest_answer_details : "modeltest_answer_id (272017 orphans)"
    students ||--o{ attent_modeltests : "student_id (262)"

    students ||--o{ watch_count : "user_id varchar (27)"
    lecture_sheets ||--o{ watch_count : "lecture_id varchar (176)"

    menus |o--o{ menus : "parent_id FK cascade"
    users ||--o{ batch_students : "created_by / updated_by"
```

## Domain map

| Domain | Tables | Admin screens |
|---|---|---|
| People | `students`, `users` (admins) | Student Info, User |
| Catalogue | `memberships` (batch), `batchpackages` (public card + pricing text), `batch_duration`, `batch_categories` | Batch › Admission Batch / Category / Duration / Package |
| Enrolment & money | `batch_students`, `batch_subscription_history`, `paidmembers`, `orders`, `admission` | Enrolled, Batch Student, Payment History, Payment Info |
| Content | `categories` (subjects), `chapters`, `lecture_sheets`, `lecture_batches`, `videos`, `books`, `help` | Subject, Chapter, Class Information, Download, Books, Add HELP |
| Assessment | `modeltests`, `modeltest_batches`, `questions`, `options`, `modeltest_answers`, `modeltest_answer_details`, `attent_modeltests`, `question_bank_*` | Live Exam List, Question Bank |
| Engagement | `watch_count`, `watch_progress`, `notices`, `notification_history` | Notice, Analytics |
| Website/CMS | `home_sections`, `menus`, `site_pages`, `mentors`, `locations`, `socials`, `business_settings`, `banners`, `galleries`, `subscribers`, `contactuses` | CMS, Banner, Gallery |

## Key semantics to know

* **"Batch"** = a `memberships` row. The public card for it is the `batchpackages` row with the same `batch_id`.
* **Root batch**: `batchpackages.fild_7` names the batch whose lectures a batch reuses. It is a varchar holding ids, the string `'null'`, empty values, or (28 rows) free marketing text. The code casts it with `(int)`, so free text becomes root 0.
* **Enrolment status** (`batch_students.enroll_status`): 0 pending, 1 approved, 2 rejected/blocked.
* **Payment approval** (`paidmembers.is_approve`): 0 pending, 1 approved, 2 rejected.
