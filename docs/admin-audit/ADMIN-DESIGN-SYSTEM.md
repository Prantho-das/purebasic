# Admin Design System (proposed)

Status: **proposal, not implemented.** Nothing here has been applied to the code.

## 1. Starting point

The admin panel has two visual systems running side by side today:

| Area | Stack | Look |
|---|---|---|
| Legacy screens (dashboard, students, enrolment, payments, batches, exams, question bank, books…) | SB Admin (Bootstrap 4), DataTables 1.10 default theme, inline styles | Dark grey top bar and sidebar, bright `#007bff` buttons, browser-default table styling, no page titles, inconsistent spacing |
| CMS area (`/admin/cms`, sections, pages, menu, mentors, reviews, settings…) | `admin/inc/cms-style.blade.php` (`--cms-*` tokens), Bootstrap 4 compatible | Minimal / Swiss: neutral surfaces, 1 px borders, one accent, semantic status chips, visible focus, reduced motion |

The CMS area is already the right direction. The proposal **promotes the CMS tokens to the whole admin panel** and re-tunes the accent to the brand used on the public site, so the admin feels like the same product.

Skill references used: `ui-ux-pro-max` (design-system query "LMS admin panel education back-office data dense", density 8 → *App Shell: sidebar + filterable data table + detail panel*, *Minimalism & Swiss*), and `dashboard-design` (tokens, components, QA). Both skills say the project's own design system wins over their generic palette (dark slate / green, Fira fonts), so their palette was **not** adopted.

## 2. Tokens

One file: `public/contents/admin/css/admin.css` (new), loaded by `layouts/admin.blade.php`. Prefix `--ad-*`. The existing `--cms-*` variables become aliases of these, so CMS pages keep working unchanged.

### Colour (light)

| Token | Value | Use |
|---|---|---|
| `--ad-bg` | `#f5f7fa` | page background |
| `--ad-surface` | `#ffffff` | cards, tables, panels |
| `--ad-subtle` | `#f8fafc` | table header, zebra, input bg |
| `--ad-border` | `#e3e8ef` | 1 px dividers |
| `--ad-border-strong` | `#cdd5df` | inputs, focusable edges |
| `--ad-text` | `#0e2a47` | headings, numbers (brand navy) |
| `--ad-text-2` | `#344054` | body |
| `--ad-muted` | `#5b6675` | labels, meta (≥ 4.5:1 on white) |
| `--ad-primary` | `#0378a6` | buttons, links, active nav (brand cyan, text-safe shade, 4.9:1 on white) |
| `--ad-primary-hover` | `#02628a` | |
| `--ad-primary-soft` | `#eaf8fd` | selected row, active nav bg |
| `--ad-accent` | `#02b3e4` | decorative only (focus ring, chart line) — never text on white |
| `--ad-people` | `#0378a6` | entity hue: students / enrolment |
| `--ad-money` | `#1d7a5f` | entity hue: payments / revenue (brand teal, darkened for text) |
| `--ad-success` / `-soft` | `#067647` / `#ecfdf3` | approved, paid |
| `--ad-warning` / `-soft` | `#b54708` / `#fffaeb` | pending, due, expiring |
| `--ad-danger` / `-soft` | `#b42318` / `#fef3f2` | rejected, blocked, destructive |
| `--ad-sidebar` | `#0e2a47` | sidebar background (brand navy, replaces `#212529`) |
| `--ad-sidebar-text` | `#c9d6e3` | |
| `--ad-sidebar-active` | `#ffffff` on `rgba(2,179,228,.16)` | |

A dark theme is **out of scope** for phase 1 (no request for it; staff use the panel in office hours). Tokens are named so it can be added later without renaming.

### Type

* Family: **Inter** (already loaded by the layout). No second family.
* Base 14 px / 1.5 for tables and forms; 13 px for meta; page title 20 px / 600; section title 15 px / 600; KPI number 26 px / 600.
* `font-variant-numeric: tabular-nums` on every number column, KPI and amount.
* Weight 500 for labels, 600 for headings; never 700+ in tables.

### Spacing, radius, elevation

* 4 px grid: 4 · 8 · 12 · 16 · 20 · 24 · 32.
* Radius: 8 px (inputs, buttons), 10 px (cards), 999 px (chips).
* Shadows: one level only (`0 1px 2px rgba(16,24,40,.05)`); modals use `--cms-shadow-lg`.

### Icons

Font Awesome 5 (already bundled) at 14–16 px, `aria-hidden="true"`; icon-only buttons get `aria-label` + `title`. No emoji.

## 3. Components

All are CSS classes on top of Bootstrap 4 (no framework swap, no build step).

| Component | Spec |
|---|---|
| **App shell** | 240 px navy sidebar, grouped sections with small caps headings; 56 px white top bar with page title, global search (student by ID / mobile / name — replaces three separate menu items), user menu. Collapses to an off-canvas drawer < 992 px. |
| **Page header** | Breadcrumb → H1 title → one-line context (optional) → primary action on the right. Every page has one. |
| **Filter bar** | Inline: selects + search + "Apply" + "Reset", state kept in the query string so links are shareable and back works. |
| **Data table** | Server-side paginated (no 100-row DataTables in the browser), sticky header, right-aligned numbers, status chip column, row actions in a kebab menu; empty, loading and error states. One paginator only. |
| **Status chip** | `approved` green, `pending` amber, `rejected/blocked` red, `expired` grey. Text + colour + icon dot (never colour alone). |
| **KPI card** | Label, number, one baseline ("vs last 30 d", "of 1 623 active"), optional sparkline. |
| **Detail drawer** | Right-side panel for a student / enrolment / payment: profile, enrolments, payments, actions. Avoids page hops. |
| **Forms** | Label above field, helper text below, error under the field, required marker, primary button bottom-right, sticky save bar on long forms (already in CMS). |
| **Confirm dialog** | Every destructive or bulk action: title names the object ("Delete batch *66th Online PG*?"), consequence sentence, typed confirmation for bulk / irreversible, danger button. Server still re-checks permission. |
| **Toast / alert** | Success toast top-right 4 s; errors stay until dismissed. Replaces raw `session('message')` text. |
| **Masked value** | Sensitive fields (OTP, password, tokens) are never rendered; phone numbers can be masked with a reveal control if needed. |

## 4. Accessibility baseline

* Contrast ≥ 4.5:1 for text, ≥ 3:1 for UI edges (tokens above were chosen for this).
* Visible focus ring (`0 0 0 3px rgba(2,179,228,.35)`) on every interactive element.
* Keyboard: sidebar, dropdowns, tables, dialogs fully operable; dialogs trap focus and return it.
* Touch targets ≥ 40 px in tables, 44 px on mobile.
* `prefers-reduced-motion` turns off transitions.
* Tables use `<th scope>`; icon buttons have labels; form inputs have `<label for>`.

## 5. Migration approach

1. Add `admin.css` + new shell (sidebar/top bar) to `layouts/admin.blade.php` — every page benefits at once.
2. Make `--cms-*` alias `--ad-*`; CMS pages need no edits.
3. Restyle DataTables globally via CSS (no JS change) as an interim step.
4. Rebuild screens module by module (order in IMPLEMENTATION-ROADMAP.md), each behind the same routes and controller methods.
