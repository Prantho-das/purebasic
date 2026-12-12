# Migrations & Change Log

A running record of database migrations and the code changes that ship with them.
Add a new dated section at the top for each day of changes.

---

## 2026-12-09

Branch: `cms-redesign`

### Database migrations

| Migration | Table | Change | Status |
|---|---|---|---|
| `2026_12_09_000001_add_batch_enroll_index_to_batch_students_table` | `batch_students` | Adds a composite index `batch_students_batch_id_enroll_status_index` on (`batch_id`, `enroll_status`) | Run locally (batch 20). **Not yet run on the server.** |
| `2026_12_09_000002_add_title_to_books_table` | `books` | Adds a nullable `title` column (string, after `id`) | Run locally (batch 21). **Not yet run on the server.** |
| `2026_12_09_000003_create_site_pages_table` | `site_pages` (new) | New table: `id`, `slug` (unique), `content` (JSON text), timestamps | Run locally. **Not yet run on the server.** |
| `2026_12_09_000004_fix_contactuses_table_for_contact_form` | `contactuses` | Restores `AUTO_INCREMENT` on `id`; changes `message` from `VARCHAR(255)` to `TEXT` | **Not yet run locally or on the server.** |

**`fix_contactuses_table_for_contact_form`, why:** the redesigned Contact page has a message form that saves to `contactuses` (read in **Admin → CMS → Messages**). The table had two problems:
- `id` is the primary key but had no `AUTO_INCREMENT` (probably lost in a database dump), so every new row got id 0 and the second message would fail.
- `message` was `VARCHAR(255)`, too short for a message.

Until it runs, the form still works: the controller gives each message the next id itself and limits messages to 255 characters (with a clear error). After it runs, messages can be up to 2,000 characters.
- Uses raw `ALTER TABLE` statements, so `doctrine/dbal` is not needed.
- `down()` makes `message` `VARCHAR(255)` again, cutting longer messages to 255 characters. It keeps `AUTO_INCREMENT` on `id`, because removing it would break the form again.

**`create_site_pages_table`, why:** stores what the admin edits in **Admin → CMS → Pages** (first page: About us). One row per page; `content` holds each section's text, photo path and on/off switch.
- The sections and fields of each page, and their default text, are defined in `config/site_pages.php`.
- Until this runs, the About page shows its default content and the Pages editor shows a notice with saving turned off. Nothing breaks.
- Founder photos are stored in `storage/app/public/pages/` (served through the `public/storage` link).
- `down()` drops the table, which removes saved page content (the page then falls back to the defaults).

**`add_title_to_books_table`, why:** a book only stored its uploaded photo. The `name` column holds the image filename, so homepage book cards showed titles like `lc_image_1.jpeg`.
- After migrating, give each existing book a title in **Admin → Books → Edit** (the list marks them "No title yet").
- Until a book has a title, the homepage card shows no title line, and admin pickers show "Untitled book #ID".
- `up()` and `down()` both check `Schema::hasColumn`, so each is safe to run twice.
- Until this migration runs, adding or editing a book fails because the column doesn't exist yet. Every page still displays.

**Why:** the admin dashboard (`/admin`) counts enrolled students per batch. Without an index, every count scanned the whole `batch_students` table.

**up()**: creates the index. It checks first with `SHOW INDEX`, so it is safe if the index already exists on a server.
**down()**: drops the index.

No columns or data are changed. The migration only adds an index, so it is safe to run on live data. On a very large table the `ALTER TABLE` may take a few seconds.

**Rollback:**
```bash
php artisan migrate:rollback --step=1
```

---

### Code changes

#### 1. `/admin` dashboard performance (not committed yet)

- `app/Http/Controllers/AdminController.php` `index()`: replaced one `COUNT(*)` query per batch (74 batches gave 77 queries) with one grouped query.
  - Before: about 257 ms server time, 77 queries.
  - After: about 27 ms, 4 queries. Output is identical.
- `resources/views/layouts/admin.blade.php`: removed duplicate and dead assets that were loaded on every admin page.
  - The Font Awesome **JS** file that was linked as a stylesheet. It was useless and blocked rendering. Icons still come from the local `fontawesome-free` CSS.
  - The second jQuery (1.9.1 from Google CDN), which overrode the local jQuery 3.3.1. No views use APIs that were removed in jQuery 3.
  - The duplicate DataTables (local 1.10.19). The CDN 1.10.21 copy is kept because it matches the CSS.
  - `js/demo/chart-area-demo.js`, an sb-admin template demo that no page uses.

> **Note on local "slowness":** `php artisan serve` uses PHP's single-threaded built-in server. On Windows it can stop answering completely: idle browser connections pile up (visible as `CLOSE_WAIT` in `netstat`). If every page, even CSS files, hangs, stop `php artisan serve` (Ctrl+C) and start it again. Running the site through Laragon's Apache (a `purebasic.test` virtual host) avoids this.

#### 2. Admin CMS redesign (commit `f4a1178`)

A new shared design system for all CMS pages, plus bug fixes.

- **Shared UI**
  - `admin/inc/cms-style`, `cms-header`, `cms-alerts`, `cms-filter`: page header with breadcrumbs and tabs, alerts, confirm-before-delete modal, image previews, sticky save bar.
- **CMS Overview**: new hub page (`admin.cms.index`) with stats. The old `home-page-edit` URL redirects to it.
- **Homepage Sections**
  - Type-aware editor for all 10 section types (`HomeSection::TYPES`).
  - Show/hide toggle and move up/down ordering.
  - Existing images are kept when the form is saved again.
  - The saved JSON shape is unchanged, so the public homepage still works.
- **Menus**
  - Grouped by location, including inactive menus.
  - Show/hide toggle; deleting a menu also deletes its child items.
  - The form page went from about 690 KB to about 64 KB.
- **Mentors**
  - Validation added.
  - A mentor that is used on the homepage cannot be deleted.
  - Image files are cleaned up.
- **Reviews**
  - Edit and update pages added.
  - Changes are synced into testimonial sections.
  - Delete now uses a `DELETE` request.
- **Locations, Social links, Site settings**
  - Validation added.
  - The settings cache (`business_setting_*`) is cleared when saving.
  - The old logo file is removed when a new one is uploaded.
- **Subscribers**: search, status filter, stats, and CSV export.
- **Bug fixes**
  - The Books section editor crashed because it queried a nonexistent `author` column.
  - Bootstrap 5 classes did not work on this Bootstrap 4 admin.
  - An icon name that does not exist in Font Awesome 5.7 was replaced.
- **Removed views:** `cms/area`, `cms/review`, `inc/cms-tab`, `mentor/view`, `review/view`.
- **New routes:** `sections.toggle`, `sections.move`, `menus.toggle`, `subscribers.export`, review edit/update.

---

### Deployment checklist (server)

```bash
git pull
composer dump-autoload
php artisan migrate --force      # runs 2026_12_09_000001 (index), 000002 (books.title) and 000003 (site_pages)
php artisan view:clear
php artisan route:clear
php artisan cache:clear          # settings are cached for 1 hour

# Optional: add the default website menus (header, Courses dropdown, 2 footer columns).
# Safe to re-run: items are matched by slug and updated, never duplicated.
# Existing menus with other slugs are left alone, so hide or delete any old duplicates in Admin → CMS → Menus.
php artisan db:seed --class=MenuSeeder --force

# Optional: fill the homepage hero with real copy and 8 courses (2 slides).
# This OVERWRITES the hero section's title, subtitle, button link and slides; it skips courses that do not exist.
php artisan db:seed --class=HeroSectionSeeder --force

# Add the pages that were missing from the menus: "Our mentors" under About us, a "Free learning"
# dropdown (Free lectures, Free exams, Help & tutorials) before Notices, and 3 footer Quick links.
# Safe to re-run: only items whose slug is missing are added. Run after MenuSeeder if you use it.
php artisan db:seed --class=MenuPagesSeeder --force
```

## 2026_12_17_000001_add_history_id_to_enrolment_settlements

Adds a nullable, indexed `enrolment_settlements.history_id`: the Renewal history payment a discount was given from. Additive only; no existing row changes. Rollback drops only this column.

## 2026_12_18_000001_add_serial_to_mentors

Adds a nullable, indexed `mentors.serial` (display order set in Admin → Mentors). Additive only; no existing row changes. Rollback drops only this column.

## 2026_12_18_000002_widen_mentor_designation

`ALTER TABLE mentors MODIFY designation TEXT NOT NULL` (was varchar(255)); widening only, every value is kept as is. `down()` does nothing on purpose: narrowing back could cut longer values.

## 2026_12_19_000001_create_payment_reviews_table

New table `payment_reviews` (decisions made in Payments → Payment checks). No existing table or row is touched. Rollback drops only this table.
