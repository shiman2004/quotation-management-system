# Codebase Cleanup & Optimization Report

**Project:** Quotation Management System (Laravel 13, Livewire 4, Flux UI, Tailwind CSS 4)  
**Branch:** `feature/codebase-cleanup` (not merged or pushed to `main`)  
**Date:** 2026-12-13

---

## 1. Project Cleanup Summary

A controlled, multi-batch cleanup was performed on branch `feature/codebase-cleanup` following a read-only codebase analysis and reference verification. Only genuinely unused starter-kit files, unused dependencies, obsolete CSS directives, and duplicated logic were removed or consolidated. Zero UI, business-rule, calculation, numbering, database-schema, or security changes were introduced.

**Net impact across 3 cleanup commits:**
- **9** unused files removed (`-395` lines).
- **3** unused direct dependencies removed (`laravel/chisel` from production `require`, `laravel/sail` from `require-dev`, and `concurrently` + 20 transitive packages from npm).
- **2** duplicated logic blocks consolidated (`CompanySetting::branding()` and `Quotation::transitionStatus()`).
- **1** redundant `INFORMATION_SCHEMA` query (`Schema::hasTable()`) eliminated from every page render.

---

## 2. Files Removed

| File | Reason |
|---|---|
| `app/Livewire/Actions/Logout.php` | Unused starter-kit action (zero references; logout forms POST directly to Fortify's `route('logout')`). |
| `resources/views/layouts/app/header.blade.php` | Unused starter-kit alternate layout (`layouts/app.blade.php` uses `layouts::app.sidebar`). |
| `resources/views/layouts/auth/card.blade.php` | Unused starter-kit alternate auth layout (`layouts/auth.blade.php` uses `layouts::auth.simple`). |
| `resources/views/layouts/auth/split.blade.php` | Unused starter-kit alternate auth layout. |
| `resources/views/flux/icon/book-open-text.blade.php` | Only referenced by removed `layouts/app/header.blade.php`. |
| `resources/views/flux/icon/folder-git-2.blade.php` | Only referenced by removed `layouts/app/header.blade.php`. |
| `resources/views/flux/icon/layout-grid.blade.php` | Only referenced by removed `layouts/app/header.blade.php`. |
| `resources/views/flux/navlist/group.blade.php` | Unused local Flux override (zero references; Flux provides its own default stub). |
| `tests/Unit/ExampleTest.php` | Trivial starter-kit `assertTrue(true)` stub with unused `RefreshDatabase` import. |

---

## 3. Files Modified

| File | Change |
|---|---|
| `app/Models/CompanySetting.php` | Added `CompanySetting::branding()` selecting only `company_name` and `logo_path` with safe `QueryException` fallback. |
| `resources/views/components/app-logo.blade.php` | Replaced inline `Schema::hasTable()` + query with `CompanySetting::branding()`. |
| `resources/views/layouts/auth/simple.blade.php` | Replaced inline `Schema::hasTable()` + query with `CompanySetting::branding()`. |
| `app/Models/Quotation.php` | Added `Quotation::transitionStatus(string $nextStatusValue): QuotationStatus`. |
| `app/Livewire/Quotations/Index.php` | Delegated status transition validation & save to `$quotation->transitionStatus()`. |
| `app/Livewire/Quotations/Show.php` | Delegated status transition validation & save to `$this->quotation->transitionStatus()`. |
| `resources/css/app.css` | Removed unused Flux Pro `@source` directive and commented-out dead CSS. |
| `composer.json` & `composer.lock` | Removed `laravel/chisel` and `laravel/sail`, updated project name/description, removed obsolete SQLite `post-create-project-cmd`. |
| `package.json` & `package-lock.json` | Removed unused `concurrently` package (21 npm packages total). |

---

## 4. Duplicate Code Eliminated

1. **Company branding resolution**: Duplicated Blade PHP query blocks in `app-logo.blade.php` and `layouts/auth/simple.blade.php` consolidated into `CompanySetting::branding()`.
2. **Quotation status transition validation**: Duplicated `QuotationStatus::tryFrom()` + `canTransitionTo()` + `ValidationException` + `save()` blocks in `Quotations\Index` and `Quotations\Show` consolidated into `Quotation::transitionStatus()`.

---

## 5. Dependencies Removed

| Ecosystem | Package | Previous Section | Reason |
|---|---|---|---|
| Composer | `laravel/chisel` (`v0.1.1`) | `require` (production) | Starter-kit installer helper only used during `composer create-project`; zero runtime references. |
| Composer | `laravel/sail` (`v1.72.0`) + `symfony/yaml` | `require-dev` | Docker Sail is not used in this project (no `compose.yaml`). |
| npm | `concurrently` (`^10.0.3`) + 20 transitive packages | `dependencies` | Zero references in `package.json`, `composer.json`, or `vite.config.js`. |

---

## 6. Assets Removed

- Removed unused Flux Pro `@source` scan path and commented-out CSS rule in `resources/css/app.css`, slightly reducing compiled CSS size (`423.95 kB` → `422.43 kB`).
- Removed 3 unused SVG Blade icon files (`book-open-text`, `folder-git-2`, `layout-grid`).

---

## 7. Performance Improvements

- **Eliminated per-request `INFORMATION_SCHEMA` query**: Previously, `app-logo.blade.php` and `layouts/auth/simple.blade.php` called `Schema::hasTable('company_settings')` on every page render. `CompanySetting::branding()` now selects only `['company_name', 'logo_path']` directly and catches `QueryException` gracefully.
- **Lighter production `vendor/`**: Removing `laravel/chisel` removes an unused package from production deployments.

---

## 8. Tests Executed & Results

| Check | Command | Result |
|---|---|---|
| **Laravel Pint** | `composer lint:check` | **Passed** |
| **PHPStan (Level 7)** | `composer types:check` | **Passed** (0 errors) |
| **PHPUnit (Full Suite)** | `php artisan test` | **Passed** (**118 tests, 623 assertions**, 0 failures; count reduced by 1 due to removing trivial `ExampleTest`) |
| **Composer Audit** | `composer audit --no-interaction` | **Passed** (0 advisories) |
| **npm Audit** | `npm audit` | **Passed** (0 vulnerabilities across 105 packages) |
| **Production Build** | `npm run build` | **Passed** (built in 522ms) |
| **Route Listing** | `php artisan route:list --except-vendor` | **Verified** |
| **Migration Status** | `php artisan migrate:status` | **Verified** (all 12 migrations Ran) |
| **Live HTTP Smoke Test** | Authenticated `GET` on `/dashboard`, `/customers`, `/products`, `/quotations`, `/quotations/create`, `/settings/company`, `/users` | **All returned 200 OK** |

---

## 9. Files & Packages Retained Due to Active Usage or Caution

- `resources/views/flux/icon/chevrons-up-down.blade.php`: Actively used by `desktop-user-menu.blade.php`.
- `resources/js/app.js`: Empty entry point referenced by `vite.config.js` and `partials/head.blade.php`; kept for standard Vite setup.
- `app/Models/CompanySetting::logoAbsolutePath()`: Retained as a tested, clean model helper.
- `laravel/pail` & `laravel/pao` (`require-dev`): Retained because `composer dev` (`php artisan dev`) uses them.
- `routes/console.php` (`inspire`): Standard Laravel default retained.
- All historical migrations in `database/migrations/`: Untouched.

---

## 10. Remaining Cleanup Opportunities (Optional / Low Priority)

- **`nullableTrimmed(?string $value): ?string`**: Small 3-line private helper repeated across 5 classes (`SaveQuotation`, `CompanySettings`, `Customers\Form`, `Products\Form`, `Quotations\Builder`). Kept local for readability and zero coupling; can be extracted to a small helper if more forms are added later.
- **Passkeys / 2FA starter-kit scaffolding**: Currently enabled and tested in `FortifyServiceProvider` and `settings/security`. Kept intact to preserve existing authentication functionality.

---

## 11. Confirmation of Preserved Functionality

All 17 required workflows remain completely intact and verified by automated tests and live route checks:
- Authentication, logout, inactive-user session revocation, and role permissions (Admin vs Staff).
- Admin-only Staff user creation and activation/deactivation.
- Customer, Category, and Product Catalogue CRUD, search, filtering, archiving, and soft deletes.
- Quotation creation, catalogue snapshotting, custom items, quantity/unit-price calculations, mutually exclusive discounts, tax overrides, row-locked numbering, draft-only editing, and terminal status locks.
- Corporate A4 PDF preview, download, and print.
- Company settings, logo upload/replace/remove, and Dashboard aggregate KPIs.

**Branch status:** Committed cleanly on `feature/codebase-cleanup`. Not merged or pushed to `main` — awaiting your approval.
