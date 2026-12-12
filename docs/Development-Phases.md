# Development Phases

Each phase requires explicit approval before starting. Each ends with tests + build passing and docs updated.

| # | Phase | Status |
|---|-------|--------|
| 0 | Project analysis & foundation planning | ✅ Complete |
| 1 | Laravel project setup (auth, layout, sidebar, Tailwind, Livewire, initial dashboard) | ✅ Complete |
| 2 | Company settings | ⏳ |
| 3 | Customer management | ⏳ |
| 4 | Product catalogue | ⏳ |
| 5 | Quotation builder (customer, items, snapshots, custom items, numbering, save) | ⏳ |
| 6 | Discounts & tax calculations | ⏳ |
| 7 | Quotation PDF generation | ⏳ |
| 8 | Quotation history & status management | ⏳ |
| 9 | Testing, security & optimisation | ⏳ |
| 10 | cPanel deployment & documentation | ⏳ |

## Phase 1 — Completed
1. Initialized Git repo on `main`, pushed docs to GitHub, and worked on branch `feature/phase-1-setup` with `.gitignore` excluding `.env`, `vendor`, `node_modules`, `public/build`, and `public/uploads`.
2. Scaffolded the official Laravel Livewire starter kit (Laravel 13.46.0, Livewire 4.4.12, Flux 2.13.1, Tailwind CSS 4) while preserving `docs/`.
3. Configured `.env` and `.env.example` for local MySQL 8.4 (`127.0.0.1:3307`, `quotation_system`) and `phpunit.xml` for `quotation_system_test`; `SESSION_DRIVER`/`CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, timezone `Asia/Colombo`.
4. Auth: disabled self-registration routes/views/links and self-account deletion; added `UserRole` enum (`admin`, `staff`) and `role` + `is_active` columns to `users`; blocked inactive users at login and via `EnsureUserIsActive` middleware; added idempotent `AdminUserSeeder` reading credentials from `.env`.
5. Base layout: clean corporate light UI with navy accent (`#1e3a5f`), sidebar (Dashboard, Create Quotation, All Quotations, Customers, Product Catalogue, Settings), responsive mobile drawer, and disabled `Soon` items for unbuilt modules.
6. Initial dashboard page (`App\Livewire\Dashboard\Dashboard`) with 4 empty-state stat cards and Recent Quotations empty state.
7. Removed unused starter-kit pieces (registration, welcome marketing page, self-delete views, repository/docs sidebar links).
8. Verified with `composer test` (Pint, PHPStan level 7, 42 PHPUnit tests / 123 assertions), `npm run build`, and live seeded admin login smoke test.

**Files/DB changes:** Laravel skeleton; migration adding `role`, `is_active` to `users`; seeder; layout/sidebar Blade; `app/Livewire/Dashboard/Dashboard.php` + view; `.env.example`.
