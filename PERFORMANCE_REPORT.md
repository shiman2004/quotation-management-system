# Performance Audit & Optimization Report

**Project:** Quotation Management System (Laravel 13, Livewire 4, Flux UI, Tailwind CSS 4, MySQL 8.4)  
**Branch:** `feature/performance-optimization` (not merged or pushed to `main`)  
**Date:** 2026-12-14

---

## 1. Initial Performance Findings & Bottlenecks Identified

1. **Duplicate `company_settings` queries (2–3× per request):** `CompanySetting::current()` and `CompanySetting::branding()` executed separate queries on the same HTTP request (3 queries on Quotation Builder and Company Settings; 2 queries on Product Catalogue and Product Creation).
2. **Unnecessary eager loading & correlated subqueries on every Livewire render:**
   - `Quotations\Builder::render()` ran `Product::active()->with('category')`, even though the builder picker never displays category names.
   - `Products\Index::render()` ran `Category::query()->withCount('products')` (correlated subquery per category) on every page render/keystroke, even when the Categories modal was closed.
   - `Quotations\Builder::render()` called `CompanySetting::current()` on every Livewire update just for the `nextNumberPreview` badge.
3. **`SELECT *` over-fetching on listing & picker queries:** `Quotations\Index`, `Products\Index`, `Customers\Index`, and `Quotations\Builder` hydrated full rows (including `notes`, `terms`, `description`, and full `User` columns) when only a subset was displayed.
4. **Noisy Livewire reactivity:** `taxName` in `Builder` and `quotation_prefix` in `CompanySettings` triggered full Livewire round-trips on every keystroke; sidebar links lacked `wire:navigate.hover` prefetching.
5. **Missing HTTP compression & browser cache headers for cPanel:** `public/.htaccess` lacked `mod_deflate` (Gzip) and `mod_expires`/`Cache-Control` rules for Vite's hashed assets (`app-*.css` is 422 KB raw vs 42 KB gzipped).
6. **Composite soft-delete indexes:** Adding composite indexes on `(deleted_at, status, quotation_date)` for `quotations` and `(deleted_at, is_active, name)` for `products` prevents full scans as records grow.
7. **Local environment factor:** Local Windows PHP 8.4 had `OPcache` disabled and Laravel `config`/`routes`/`events` uncached (`APP_DEBUG=true`), causing PHP to re-parse framework files from disk on every request.

---

## 2. Files Modified / Added

| File | Optimization |
|---|---|
| `app/Models/CompanySetting.php` | Request-scoped container memoization for `current()` (auto-flushed on `saved`/`deleted`), reused by `branding()`. |
| `app/Livewire/Products/Index.php` | Narrow `SELECT` columns, `category:id,name`, and deferred `withCount('products')` only when Categories modal is open. |
| `resources/views/livewire/products/index.blade.php` | Conditional `@if ($showCategoriesModal)` inside Categories modal to avoid rendering unused modal DOM when closed. |
| `app/Livewire/Quotations/Index.php` | Narrow `SELECT` columns on `quotations` and `creator:id,name`. |
| `app/Livewire/Customers/Index.php` | Narrow `SELECT` columns on `customers`. |
| `app/Livewire/Quotations/Builder.php` | Removed unused `->with('category')`, narrow `SELECT` on customer/product pickers, locked `nextNumberPreview` on `mount()`. |
| `resources/views/livewire/quotations/builder.blade.php` | Changed `taxName` to `wire:model.blur`; smoothed numeric live preview debounce (`200ms` → `350ms`). |
| `app/Livewire/Settings/CompanySettings.php` | Added `#[Locked] ?int $quotation_number_year`; computed `nextNumberPreview` in memory (0 DB queries). |
| `resources/views/livewire/settings/company-settings.blade.php` | Debounced `quotation_prefix` (`wire:model.live.debounce.300ms`). |
| `resources/views/layouts/app/sidebar.blade.php` | Enabled Livewire 4 `wire:navigate.hover` prefetching on all sidebar links. |
| `resources/views/components/app-logo.blade.php` | Added `width="32" height="32" decoding="async"` on sidebar logo. |
| `resources/views/layouts/auth/simple.blade.php` | Added `decoding="async"` on login logo. |
| `public/.htaccess` | Added cPanel-compatible `mod_deflate` Gzip compression and `mod_expires`/`Cache-Control` immutable caching for static assets. |
| `database/migrations/2026_12_14_130217_add_performance_indexes_to_quotations_and_products_tables.php` | Reversible migration adding composite indexes on `quotations` and `products`. |

---

## 3. Before-and-After Measurements

Measured with the same 3-run-average fresh-request benchmark against local MySQL 8.4 (`quotation_system`), resetting `company_settings.current` before every simulated request to match real PHP-FPM / Apache per-request lifecycles:

| Page | Before (Avg ms / Queries) | After (Avg ms / Queries) | Query Reduction |
|---|---:|---:|---:|
| 1. Login (guest) | 8.5 ms / 3 queries | 7.7 ms / 3 queries | — (DB 1.23 → 0.86 ms) |
| 2. Dashboard | 14.0 ms / 6 queries | 12.7 ms / 6 queries | — (already 1 aggregate SQL) |
| 3. Customer listing | 115.4 ms / 6 queries | 15.6 ms / 6 queries | Narrow `SELECT` columns |
| 4. Customer creation | 51.7 ms / 4 queries | 14.4 ms / 4 queries | — |
| 5. Product catalogue | 192.0 ms / 7 queries | 16.0 ms / 6 queries | **-1 query** + dropped `withCount` subquery |
| 6. Product creation | 76.9 ms / 6 queries | 14.0 ms / 5 queries | **-1 query** |
| 7. Quotation listing | 17.6 ms / 7 queries | 17.6 ms / 7 queries | Narrow `SELECT` + `creator:id,name` |
| 8. Quotation builder | 21.1 ms / 8 queries | 19.7 ms / 6 queries | **-2 queries** + dropped unused `categories` |
| 9. PDF generation | 215.0 ms / 7 queries | 212.3 ms / 7 queries | DomPDF CPU-bound (~210 ms) |
| 10. Company settings | 351.3 ms / 6 queries | 19.1 ms / 4 queries | **-2 queries** (0 DB on prefix edits) |
| 11. User management | 69.0 ms / 5 queries | 14.9 ms / 5 queries | — |

- **Peak Memory:** `64 MB` (unchanged, well within 128 MB cPanel limit).
- **Frontend Build (`npm run build`):**
  - `app-*.css`: `422.65 kB` raw / **`42.10 kB` gzipped** (served compressed + `immutable` cached via `public/.htaccess`)
  - `passkeys-*.js`: `12.07 kB` raw / **`3.90 kB` gzipped**
  - `app-*.js`: `0.00 kB`
  - Built in `666 ms`.

---

## 4. Database Improvements

- Added reversible migration `2026_12_14_130217_add_performance_indexes_to_quotations_and_products_tables.php`:
  - `quotations_deleted_status_date_idx` on `quotations(deleted_at, status, quotation_date)` — accelerates Dashboard KPI aggregation and Quotation History filtering by status/date range.
  - `products_deleted_active_name_idx` on `products(deleted_at, is_active, name)` — accelerates Quotation Builder active-product picker and Product Catalogue filtering/sorting.
- Eliminated unnecessary `SELECT *` hydration on `customers`, `products`, `quotations`, and `users` (`creator:id,name`).
- Zero financial or quotation data cached — all calculations and document numbering remain 100% live and transactional.

---

## 5. Livewire & Frontend Improvements

- **Hover prefetching (`wire:navigate.hover`)** on all sidebar links makes navigation feel near-instant.
- **Reduced Livewire round-trips:** `taxName` synced on blur, `quotation_prefix` debounced (`300ms`) with in-memory preview, numeric builder inputs debounced (`350ms`), and `nextNumberPreview` locked on `mount()`.
- **Static asset delivery:** `public/.htaccess` enables Gzip (`mod_deflate`) and 1-year `immutable` caching (`mod_expires` + `mod_headers`) for Vite's hashed CSS/JS/font bundles.
- **CLS prevention:** Added `decoding="async"` and explicit dimensions on sidebar/login logos.

---

## 6. cPanel Shared Hosting Compatibility & Production Checklist

All optimizations are 100% compatible with standard cPanel shared hosting (no Redis, Supervisor, or Node.js runtime required):
1. Enable **OPcache** in cPanel → *Select PHP Version* (Extensions → `opcache`) — single largest speed boost on PHP 8.3/8.4.
2. Run `composer install --no-dev --optimize-autoloader` locally before uploading `vendor/`.
3. Run `php artisan optimize` on cPanel after deploying (caches config, routes, views, and events).
4. Set `APP_ENV=production` and `APP_DEBUG=false` in production `.env`.
5. Keep `public/.htaccess` deployed for Gzip compression and immutable browser caching.

*(For faster local Windows development as well, enabling `zend_extension=opcache` and `opcache.enable=1` in `C:\php84\php.ini` eliminates local PHP file re-parsing overhead.)*

---

## 7. Remaining Limitations

- **DomPDF CPU time (~210 ms):** Generating an A4 PDF in pure PHP (DomPDF) is inherently CPU-bound; acceptable for on-demand quotation downloads on shared hosting.
- **Database sessions:** Each request performs standard session read/write queries (`SESSION_DRIVER=database`), which is the required trade-off for cPanel hosting without Redis.

---

## 8. Test & Audit Results

| Check | Command | Result |
|---|---|---|
| **Laravel Pint** | `composer lint:check` | **Passed** |
| **PHPStan (Level 7)** | `composer types:check` | **Passed** (0 errors) |
| **PHPUnit (Full Suite)** | `php artisan test` | **Passed** (**120 tests, 635 assertions**, 0 failures) |
| **Composer Audit** | `composer audit --no-interaction` | **Passed** (0 advisories) |
| **npm Audit** | `npm audit` | **Passed** (0 vulnerabilities) |
| **Production Build** | `npm run build` | **Passed** (`666 ms`) |

All existing workflows, UI design, calculations, quotation numbering, security protections, and authorization rules remain completely intact.
