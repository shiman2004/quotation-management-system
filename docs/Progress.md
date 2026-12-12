# Progress

_Last updated: 2026-12-12 — Phase 10 (All Phases Complete)_

## Completed

### Phase 0 — Analysis & planning
- Environment inspected (see below).
- Stack and versions selected: Laravel 13, PHP 8.4 (min 8.3), Livewire 4, Tailwind 4, MySQL 8, DomPDF.
- Documentation created: PRD, Architecture, Database, Business-Rules, Development-Phases, Progress.

### Phase 1 — Laravel project setup
- Repository pushed to GitHub (`main`); Phase 1 implemented on branch `feature/phase-1-setup`.
- Scaffolded official Laravel Livewire starter kit: Laravel 13.46.0, Livewire 4.4.12, Flux 2.13.1, Tailwind CSS 4.
- Configured MySQL 8.4 (`127.0.0.1:3307`): created `quotation_system` and `quotation_system_test` databases; `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, `APP_TIMEZONE=Asia/Colombo`.
- Auth hardening:
  - Self-registration disabled (`Features::registration()` off; registration routes return 404; Sign up link removed).
  - Self-account deletion removed (internal tool; accounts managed by admins).
  - Added `UserRole` enum (`admin`, `staff`) and migration adding `role` + `is_active` to `users`.
  - Inactive users blocked at login (`Fortify::authenticateUsing`) without leaking account existence on wrong passwords, and active sessions terminated via `EnsureUserIsActive` middleware.
  - Added idempotent `AdminUserSeeder` reading `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` from `.env` (via `config/app.php`).
- UI & layout:
  - Corporate light theme with navy accent (`#1e3a5f`), dark-mode compatible.
  - Responsive sidebar with mobile drawer: Dashboard, Create Quotation (disabled), All Quotations (disabled), Customers (disabled), Product Catalogue (disabled), Settings.
  - Class-based Livewire `App\Livewire\Dashboard\Dashboard` with empty-state stat cards and Recent Quotations placeholder; root `/` redirects to `/dashboard`.
- Verified:
  - `composer test`: Pint passed, PHPStan level 7 passed (0 errors), PHPUnit passed (42 tests, 123 assertions) on MySQL `quotation_system_test`.
  - `npm run build`: succeeded cleanly.
  - Live HTTP smoke test: `/login` 200, `/register` 404, seeded admin login redirects to `/dashboard` 200.

### Phase 2 — Company Settings
- Merged `feature/phase-1-setup` into `main`; implemented Phase 2 on branch `feature/phase-2-company-settings`.
- Added `company_settings` migration, `App\Models\CompanySetting` model (`current()`, `logoUrl()`, `logoAbsolutePath()`, `nextQuotationNumberPreview()`), and idempotent `CompanySettingSeeder` (wired into `DatabaseSeeder`).
- Added `uploads` disk rooted at `public/uploads` in `config/filesystems.php`.
- Defined `manage-settings` Gate (admin only) in `AppServiceProvider`; guarded `/settings/company`, Livewire actions, sidebar link, and settings sub-nav link.
- Built class-based `App\Livewire\Settings\CompanySettings` with:
  - Company profile fields + logo upload (PNG/JPG/WebP, max 2 MB, random filename on `uploads` disk, SVG rejected, automatic cleanup on replace/remove).
  - Quotation defaults: 3-letter currency code (normalized uppercase), quotation prefix with live next-number preview (`QT-00001`), validity days (1–365), default terms; `next_quotation_number` protected from accidental reset.
  - Tax configuration: `tax_enabled`, `tax_name`, `default_tax_rate` (0–100, 2 dp via `bcadd`), `allow_tax_override`.
- Verified:
  - `composer test`: Pint passed, PHPStan level 7 passed (0 errors), PHPUnit passed (51 tests, 187 assertions).
  - `npm run build`: succeeded cleanly.
  - Live HTTP smoke test: `/settings/company` returns 200 with form and `QT-00001` preview.

### Phase 3 — Customer Management
- Merged `feature/phase-2-company-settings` into `main`; implemented Phase 3 on branch `feature/phase-3-customers`.
- Added `customers` migration (`name` and `phone` indexed, soft deletes), `App\Models\Customer` (`scopeSearch`, `displayLabel`), and `CustomerFactory`.
- Built class-based `App\Livewire\Customers\Index` (15/page pagination, debounced search across name/company/phone/email, customer detail modal, soft-delete confirmation, empty states) and `App\Livewire\Customers\Form` (create & edit).
- Wired `/customers`, `/customers/create`, and `/customers/{customer}/edit` routes and enabled the **Customers** sidebar link.
- Verified:
  - `composer test`: Pint passed, PHPStan level 7 passed (0 errors), PHPUnit passed (60 tests, 244 assertions).
  - `npm run build`: succeeded cleanly.
  - Live HTTP smoke test: `/customers` and `/customers/create` return 200.

### Phase 4 — Product Catalogue
- Merged `feature/phase-3-customers` into `main`; implemented Phase 4 on branch `feature/phase-4-products`.
- Added `categories` and `products` migrations (`category_id` `nullOnDelete`, unique nullable `sku`, `decimal(12,2)` `selling_price`, `['is_active', 'category_id']` index, soft deletes), `Category` and `Product` models (`scopeActive`, `scopeSearch`), and factories.
- Built class-based `App\Livewire\Products\Index` (15/page pagination, debounced search, category & status filters, detail modal, archive/activate toggle, soft-delete, category management modal) and `App\Livewire\Products\Form` (create & edit, `bcadd` 2-dp formatting, SKU uniqueness).
- Wired `/products`, `/products/create`, and `/products/{product}/edit` routes and enabled the **Product Catalogue** sidebar link.
- Verified:
  - `composer test`: Pint passed, PHPStan level 7 passed (0 errors), PHPUnit passed (69 tests, 317 assertions).
  - `npm run build`: succeeded cleanly.
  - Live HTTP smoke test: `/products` and `/products/create` return 200.

### Phase 5 — Quotation Builder
- Branched `feature/phase-5-quotation-builder` from `main`.
- Added `QuotationStatus`, `DiscountMode`, and `DiscountType` enums, `quotations` and `quotation_items` migrations (`restrictOnDelete` on customer/user/quotation FKs, `nullOnDelete` on `product_id`, soft deletes on quotations), models, and factories.
- Implemented core domain layer:
  - `QuotationCalculationService`: pure stateless `bcmath` string arithmetic with half-up 2-dp rounding at each step.
  - `DocumentNumberService`: row-locked (`lockForUpdate`) sequential numbering (`{prefix}{5-digit sequence}`, naturally expands past 99999).
  - `SaveQuotation` action: validates business rules, recomputes totals server-side, snapshots customer/product/tax data, assigns number on create inside one DB transaction, enforces draft-only editing.
- Built class-based `App\Livewire\Quotations\Builder` (searchable customer picker + inline New Customer modal, active-only catalogue picker with snapshotting & price override, custom items, live totals preview) and `App\Livewire\Quotations\Show`.
- Wired real quotation counts and recent quotations into `Dashboard`, registered `/quotations/create`, `/quotations/{quotation}`, and `/quotations/{quotation}/edit`, and enabled **Create Quotation** in the sidebar.
- Verified:
  - `composer test`: Pint passed, PHPStan level 7 passed (0 errors), PHPUnit passed (84 tests, 405 assertions).
  - `npm run build`: succeeded cleanly.
  - Live HTTP smoke test: `/quotations/create` returns 200 with `Next: QT-00001`.

### Phase 6 — Discounts & Tax Calculations
- Merged `feature/phase-5-quotation-builder` into `main`; implemented Phase 6 on branch `feature/phase-6-discounts-tax`.
- Enforced `allow_tax_override` server-side in `SaveQuotation` (locked to company defaults on create / existing snapshot on edit when disabled).
- Added Discount mode UI (`none`, `line`, `overall` with `percent`/`fixed`, automatic clearing on mode switch) and per-quotation Tax controls to `Quotations\Builder`, backed by live `QuotationCalculationService` previews.
- Updated `Quotations\Show` to render line-level Discount column, discount summary labels, and Taxable Amount.
- Verified:
  - `composer test`: Pint passed, PHPStan level 7 passed (0 errors), PHPUnit passed (94 tests, 465 assertions).
  - `npm run build`: succeeded cleanly.

### Phase 7 — Quotation PDF Generation
- Merged `feature/phase-6-discounts-tax` into `main`; implemented Phase 7 on branch `feature/phase-7-pdf`.
- Installed `barryvdh/laravel-dompdf` v3.1.2 (`dompdf/dompdf` v3.1.6).
- Built `App\Services\PdfService` (renders from saved `Quotation` records only, A4 portrait, `isRemoteEnabled=false`, embeds validated local logo as base64 data URI for cross-OS/cPanel reliability).
- Created corporate A4 PDF Blade template (`resources/views/pdf/quotation.blade.php`) with company header & logo, quotation meta, snapshotted customer block, itemized table (with conditional Discount column), financial summary, notes/terms, and signature block.
- Added `QuotationPdfController` (`preview` / `download`), registered `/quotations/{quotation}/pdf/preview` and `/quotations/{quotation}/pdf/download`, and added Preview PDF, Download PDF, and Print buttons on `Quotations\Show`.
- Verified:
  - `composer test`: Pint passed, PHPStan level 7 passed (0 errors), PHPUnit passed (98 tests, 488 assertions).
  - `npm run build`: succeeded cleanly.

### Phase 8 — Quotation History & Status Management
- Merged `feature/phase-7-pdf` into `main`; implemented Phase 8 on branch `feature/phase-8-history-status`.
- Added `App\Policies\QuotationPolicy` (Admin-only delete; draft-only edit; Admin & Staff view/create/status updates) and wired authorization into `Index`, `Show`, `Builder`, and `QuotationPdfController`.
- Added `allowedTransitions()` / `canTransitionTo()` to `QuotationStatus` and `scopeSearch()` to `Quotation`.
- Built `App\Livewire\Quotations\Index` (15/page pagination, search, status & date-range filters, quick status menu, PDF download, admin-only soft-delete) and added status transition + admin delete controls to `Quotations\Show`.
- Enabled **All Quotations** in sidebar and added **View all** link on Dashboard.
- Verified:
  - `composer test`: Pint passed, PHPStan level 7 passed (0 errors), PHPUnit passed (104 tests, 519 assertions).
  - `npm run build`: succeeded cleanly.

### Phase 9 — Testing, Security & Optimisation
- Merged `feature/phase-8-history-status` into `main`; implemented Phase 9 on branch `feature/phase-9-security-optimisation`.
- Verified `composer audit`: 0 security vulnerability advisories.
- Added `AddSecurityHeaders` middleware (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`) to `web` middleware.
- Added `public/uploads/.htaccess` blocking directory listing and PHP/script execution on Apache/cPanel.
- Enabled `Model::preventLazyLoading()` and `Model::preventSilentlyDiscardingAttributes()` in non-production; consolidated `Dashboard` KPI queries into a single aggregate SQL query.
- Added `SecurityAndWorkflowTest` covering headers, unverified user access, XSS escaping, and full end-to-end quotation lifecycle.
- Verified:
  - `composer test`: Pint passed, PHPStan level 7 passed (0 errors), PHPUnit passed (108 tests, 575 assertions, zero N+1s).
  - `npm run build`: succeeded cleanly.

### Phase 10 — cPanel Deployment & Documentation
- Merged `feature/phase-9-security-optimisation` into `main`; implemented Phase 10 on branch `feature/phase-10-deployment-docs`.
- Added root `README.md` with project overview, stack, local setup, verification commands, and documentation links.
- Added `docs/Deployment-cPanel.md` with complete cPanel shared hosting deployment instructions, production `.env` template, document root options, permissions, post-deployment checklist, and update steps.
- Merged Phase 10 into `main` and pushed all 10 phases to `origin/main`.

## Environment (local, Windows)
| Tool | Found | Notes |
|------|-------|-------|
| PHP | 8.4.24 NTS (`C:\php84`) | Extensions OK incl. bcmath, gd, intl, mbstring, pdo_mysql, zip, fileinfo. `pdo_sqlite` DLL present but **not enabled**. |
| Composer | 2.10.2 | |
| MySQL | Server 8.4.9 service `MySQL84` on **port 3307** | Databases `quotation_system` and `quotation_system_test` created (`utf8mb4_unicode_ci`). |
| XAMPP | Present (PHP 8.2.12, MariaDB) | Not used — PHP 8.2 too old for Laravel 13. |
| Node / npm | 24.18.1 / 11.11.1 | Local asset builds only. |
| Git | 2.52.0 | Remote `origin` set to `https://github.com/shiman2004/quotation-management-system.git`. |

## Pending
- None — all 10 development phases are complete. Ready for cPanel production deployment once hosting PHP/MySQL versions and any remaining `[PENDING]` business rules are confirmed.
- Owner decisions listed in `Business-Rules.md` (`[PENDING]` items).

## Known Issues / Risks
- Hosting PHP version unknown — must be ≥ 8.3.
- Hosting MySQL/MariaDB version unknown.
