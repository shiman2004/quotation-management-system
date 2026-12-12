# Development Phases

Each phase requires explicit approval before starting. Each ends with tests + build passing and docs updated.

| # | Phase | Status |
|---|-------|--------|
| 0 | Project analysis & foundation planning | ✅ Complete — awaiting approval |
| 1 | Laravel project setup (auth, layout, sidebar, Tailwind, Livewire, initial dashboard) | ⏳ Not started |
| 2 | Company settings | ⏳ |
| 3 | Customer management | ⏳ |
| 4 | Product catalogue | ⏳ |
| 5 | Quotation builder (customer, items, snapshots, custom items, numbering, save) | ⏳ |
| 6 | Discounts & tax calculations | ⏳ |
| 7 | Quotation PDF generation | ⏳ |
| 8 | Quotation history & status management | ⏳ |
| 9 | Testing, security & optimisation | ⏳ |
| 10 | cPanel deployment & documentation | ⏳ |

## Phase 1 — Plan (proposed)
1. `git init`, `.gitignore` (excludes `.env`, `vendor`, `node_modules`, `public/build`, `public/uploads`), initial commit of `docs/` on `main`, then work on branch `feature/phase-1-setup`.
2. Scaffold the official Laravel Livewire starter kit (Laravel 13) into a temporary folder and move it into this directory (the scaffolder needs an empty target; `docs/` is preserved).
3. Configure `.env` for local MySQL 8.4 (`127.0.0.1:3307`, database `quotation_system`) and create `quotation_system_test` for tests; `SESSION_DRIVER`/`CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, timezone `Asia/Colombo`.
4. Auth: disable registration route/links; add `role` + `is_active` to users; block inactive users at login; `AdminUserSeeder` (credentials from `.env` values, not hardcoded).
5. Base layout: sidebar (Dashboard, Create Quotation, All Quotations, Customers, Product Catalogue, Settings) with navy accent, responsive mobile drawer; links to modules not yet built shown as disabled.
6. Initial dashboard page (class-based Livewire component) with layout and empty-state cards; real statistics wired in Phase 5/8 when `quotations` exists.
7. Remove starter-kit pieces not needed (registration, welcome page marketing content).
8. Verify: `php artisan test`, `npm run build`, manual login check. Update `Progress.md`.

**Files/DB changes:** Laravel skeleton; migration adding `role`, `is_active` to `users`; seeder; layout/sidebar Blade; `app/Livewire/Dashboard/Dashboard.php` + view; `.env.example`.
