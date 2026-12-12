# Development Phases

Each phase requires explicit approval before starting. Each ends with tests + build passing and docs updated.

| # | Phase | Status |
|---|-------|--------|
| 0 | Project analysis & foundation planning | ✅ Complete |
| 1 | Laravel project setup (auth, layout, sidebar, Tailwind, Livewire, initial dashboard) | ✅ Complete |
| 2 | Company settings | ✅ Complete |
| 3 | Customer management | ✅ Complete |
| 4 | Product catalogue | ✅ Complete |
| 5 | Quotation builder (customer, items, snapshots, custom items, numbering, save) | ✅ Complete |
| 6 | Discounts & tax calculations | ✅ Complete |
| 7 | Quotation PDF generation | ✅ Complete |
| 8 | Quotation history & status management | ✅ Complete |
| 9 | Testing, security & optimisation | ✅ Complete |
| 10 | cPanel deployment & documentation | ✅ Complete |

## Phase 1 — Completed
1. Initialized Git repo on `main`, pushed docs to GitHub, and worked on branch `feature/phase-1-setup` with `.gitignore` excluding `.env`, `vendor`, `node_modules`, `public/build`, and `public/uploads`.
2. Scaffolded the official Laravel Livewire starter kit (Laravel 13.46.0, Livewire 4.4.12, Flux 2.13.1, Tailwind CSS 4) while preserving `docs/`.
3. Configured `.env` and `.env.example` for local MySQL 8.4 (`127.0.0.1:3307`, `quotation_system`) and `phpunit.xml` for `quotation_system_test`; `SESSION_DRIVER`/`CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, timezone `Asia/Colombo`.
4. Auth: disabled self-registration routes/views/links and self-account deletion; added `UserRole` enum (`admin`, `staff`) and `role` + `is_active` columns to `users`; blocked inactive users at login and via `EnsureUserIsActive` middleware; added idempotent `AdminUserSeeder` reading credentials from `.env`.
5. Base layout: clean corporate light UI with navy accent (`#1e3a5f`), sidebar (Dashboard, Create Quotation, All Quotations, Customers, Product Catalogue, Settings), responsive mobile drawer, and disabled `Soon` items for unbuilt modules.
6. Initial dashboard page (`App\Livewire\Dashboard\Dashboard`) with 4 empty-state stat cards and Recent Quotations empty state.
7. Removed unused starter-kit pieces (registration, welcome marketing page, self-delete views, repository/docs sidebar links).
8. Verified with `composer test` (Pint, PHPStan level 7, 42 PHPUnit tests / 123 assertions), `npm run build`, and live seeded admin login smoke test.

## Phase 2 — Completed
1. Merged `feature/phase-1-setup` into `main` and worked on branch `feature/phase-2-company-settings`.
2. Added `company_settings` migration, `App\Models\CompanySetting` model (`current()`, `logoUrl()`, `logoAbsolutePath()`, `nextQuotationNumberPreview()`), and idempotent `CompanySettingSeeder`.
3. Configured dedicated `uploads` filesystem disk rooted at `public/uploads` (no `storage:link` symlink required on cPanel).
4. Defined `manage-settings` Gate (admin only) in `AppServiceProvider`; protected `/settings/company` route and `CompanySettings` Livewire actions; surfaced navigation link only to admins.
5. Built class-based `App\Livewire\Settings\CompanySettings` + view with company profile, PNG/JPG/WebP logo upload/preview/remove (max 2 MB, SVG rejected, old file cleanup), quotation defaults (currency, prefix with live next-number preview, validity days, default terms), and tax configuration (`tax_enabled`, `tax_name`, `default_tax_rate`, `allow_tax_override`).
6. Verified with `composer test` (Pint, PHPStan level 7, 51 PHPUnit tests / 187 assertions), `npm run build`, and live HTTP smoke test.

## Phase 3 — Completed
1. Merged `feature/phase-2-company-settings` into `main` and worked on branch `feature/phase-3-customers`.
2. Added `customers` migration (indexed `name`, `phone`, soft deletes), `App\Models\Customer` model (`scopeSearch()`, `displayLabel()`), and `CustomerFactory`.
3. Built class-based `App\Livewire\Customers\Index` (paginated list, debounced search across name/company/phone/email, detail view modal, soft-delete with confirmation, empty states) and `App\Livewire\Customers\Form` (create & edit with validation).
4. Registered `/customers`, `/customers/create`, and `/customers/{customer}/edit` routes for authenticated users and enabled **Customers** in the sidebar.
5. Verified with `composer test` (Pint, PHPStan level 7, 60 PHPUnit tests / 244 assertions), `npm run build`, and live HTTP smoke test.

## Phase 4 — Completed
1. Merged `feature/phase-3-customers` into `main` and worked on branch `feature/phase-4-products`.
2. Added `categories` and `products` migrations (nullable `category_id` with `nullOnDelete`, unique nullable `sku`, `decimal(12,2)` `selling_price`, composite index on `['is_active', 'category_id']`, soft deletes), `Category` and `Product` models (`scopeActive()`, `scopeSearch()`), and factories.
3. Built class-based `App\Livewire\Products\Index` (paginated catalogue, search, category & status filters, product detail modal, archive/activate toggle, soft-delete, and inline Category management modal) and `App\Livewire\Products\Form` (create & edit with `bcadd` decimal formatting and SKU uniqueness).
4. Registered `/products`, `/products/create`, and `/products/{product}/edit` routes and enabled **Product Catalogue** in the sidebar.
5. Verified with `composer test` (Pint, PHPStan level 7, 69 PHPUnit tests / 317 assertions), `npm run build`, and live HTTP smoke test.

## Phase 5 — Completed
1. Branched `feature/phase-5-quotation-builder` from `main`.
2. Added `QuotationStatus`, `DiscountMode`, and `DiscountType` enums, `quotations` and `quotation_items` migrations (matching `Database.md`, with `restrictOnDelete` on historical FKs and soft deletes on quotations), `Quotation` and `QuotationItem` models, and factories.
3. Implemented `QuotationCalculationService` (pure stateless `bcmath` string arithmetic with half-up 2-decimal rounding at every step), `DocumentNumberService` (`SELECT ... FOR UPDATE` row-locked sequential numbering), and `SaveQuotation` action (transactional save, server-side recalculation, customer + product + tax snapshots, mutually-exclusive discount guard, draft-only edit enforcement).
4. Built class-based `App\Livewire\Quotations\Builder` (customer picker + inline New Customer modal, active-only catalogue product search with snapshot & price override, custom items, live preview totals) and `App\Livewire\Quotations\Show`; wired real quotation KPI stats and recent quotations list into `Dashboard`; enabled **Create Quotation** in the sidebar.
5. Verified with `composer test` (Pint, PHPStan level 7, 84 PHPUnit tests / 405 assertions), `npm run build`, and live HTTP smoke test.

## Phase 6 — Completed
1. Merged `feature/phase-5-quotation-builder` into `main` and worked on branch `feature/phase-6-discounts-tax`.
2. Enforced `allow_tax_override` server-side in `SaveQuotation` (locks tax fields to Company Settings on create or existing snapshot on edit when overrides are disabled).
3. Added mutually exclusive Discount controls (`No Discount`, `Individual Product Discount`, `Overall Quotation Discount`, each supporting percentage or fixed amount) and per-quotation Tax controls (respecting `allow_tax_override`) to `Quotations\Builder` with automatic clearing of inactive discount fields and live `bcmath` preview.
4. Updated `Quotations\Show` to display per-line discount column (in line mode), discount summary labels, and taxable amount breakdown.
5. Expanded unit tests (`QuotationCalculationServiceTest`) and added `DiscountsAndTaxTest`; verified with `composer test` (Pint, PHPStan level 7, 94 PHPUnit tests / 465 assertions) and `npm run build`.

## Phase 7 — Completed
1. Merged `feature/phase-6-discounts-tax` into `main`, branched `feature/phase-7-pdf`, and installed `barryvdh/laravel-dompdf` v3.1.2 (DomPDF 3.1.6).
2. Implemented `App\Services\PdfService` rendering saved quotations to A4 portrait PDF with `isRemoteEnabled=false` and local company logo embedded as base64 data URI from the `uploads` disk.
3. Built corporate A4 template `resources/views/pdf/quotation.blade.php` with company block + logo, quotation meta, snapshotted customer block, multi-page-safe item table (with conditional line Discount column), financial summary, notes/terms, and signature area.
4. Added `QuotationPdfController` (`preview` inline stream and `download` attachment), registered `/quotations/{quotation}/pdf/preview` and `/quotations/{quotation}/pdf/download`, and added **Preview PDF**, **Download PDF**, and **Print** actions to `Quotations\Show`.
5. Verified with `composer test` (Pint, PHPStan level 7, 98 PHPUnit tests / 488 assertions) and `npm run build`.

## Phase 8 — Completed
1. Merged `feature/phase-7-pdf` into `main` and worked on branch `feature/phase-8-history-status`.
2. Added `App\Policies\QuotationPolicy` (Admin & Staff view/create/updateStatus; draft-only `update`; Admin-only `delete`) and enforced it in `Builder`, `Show`, `Index`, and `QuotationPdfController`.
3. Added explicit workflow transitions (`allowedTransitions()`, `canTransitionTo()`) on `QuotationStatus` (`Draft -> Sent | Expired`; `Sent -> Accepted | Rejected | Expired | Draft`; terminal states locked).
4. Built class-based `App\Livewire\Quotations\Index` (paginated history, search by number/customer/company/phone, status filter, date range filter, quick status dropdown, PDF download, admin-only soft-delete) and enhanced `Quotations\Show` with status dropdown and admin-only delete.
5. Enabled **All Quotations** in the sidebar and added **View all** link on the Dashboard; verified with `composer test` (Pint, PHPStan level 7, 104 PHPUnit tests / 519 assertions) and `npm run build`.

## Phase 9 — Completed
1. Merged `feature/phase-8-history-status` into `main`, branched `feature/phase-9-security-optimisation`, and verified `composer audit` (0 security advisories).
2. Added `App\Http\Middleware\AddSecurityHeaders` (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`) to the `web` middleware group.
3. Added `public/uploads/.htaccess` disabling directory listing and script execution inside `public/uploads/` on Apache/cPanel; updated `.gitignore` to track only `.htaccess` inside `public/uploads/`.
4. Enabled `Model::preventLazyLoading()` and `Model::preventSilentlyDiscardingAttributes()` in non-production environments and consolidated `Dashboard` KPI stats into a single aggregate SQL query.
5. Added `SecurityAndWorkflowTest` (security headers, unverified user blocks, XSS escaping, full end-to-end lifecycle); verified with `composer test` (Pint, PHPStan level 7, 108 PHPUnit tests / 575 assertions) and `npm run build`.

## Phase 10 — Completed
1. Merged `feature/phase-9-security-optimisation` into `main` and worked on branch `feature/phase-10-deployment-docs`.
2. Created root `README.md` with feature overview, stack, local setup, quality checks, and documentation index.
3. Created `docs/Deployment-cPanel.md` covering PHP 8.3+/extensions prerequisites, local production build (`npm run build` + `composer install --no-dev --optimize-autoloader`), document root options (Option A `/public` and Option B `public_html` fallback), production `.env`, `migrate --force` / `db:seed --force` / `optimize`, permissions, post-deployment verification checklist, and zero-downtime update steps.
4. Verified final `composer test` (Pint, PHPStan level 7, 108 PHPUnit tests / 575 assertions) and `npm run build`, merged all phases into `main`, and pushed to GitHub.

**Files/DB changes:** Laravel skeleton; migration adding `role`, `is_active` to `users`; seeder; layout/sidebar Blade; `app/Livewire/Dashboard/Dashboard.php` + view; `.env.example`.
