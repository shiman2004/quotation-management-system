# Progress

_Last updated: 2026-12-12 — Phase 1_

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
- Owner approval to start Phase 2 (Company Settings).
- Owner decisions listed in `Business-Rules.md` (`[PENDING]` items).

## Known Issues / Risks
- Hosting PHP version unknown — must be ≥ 8.3.
- Hosting MySQL/MariaDB version unknown.
