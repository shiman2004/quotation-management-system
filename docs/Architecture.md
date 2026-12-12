# Architecture

## 1. Stack
| Layer | Choice | Notes |
|-------|--------|-------|
| Language | PHP 8.4 (min 8.3) | Local: PHP 8.4.24. Host must offer ≥ 8.3. |
| Framework | Laravel 13.x | Released Mar 2026; bug fixes to ~Q3 2027, security to Mar 2028. |
| UI | Blade + Livewire 4 + Tailwind CSS 4 | Alpine.js ships with Livewire; used only where needed. |
| Auth | Official Laravel Livewire starter kit | Login, password reset, profile. Registration disabled. Uses free Flux UI components (no Flux Pro). |
| Database | MySQL 8 (MariaDB 10.6+ compatible) | Local: MySQL 8.4 on port **3307**. |
| PDF | `barryvdh/laravel-dompdf` (DomPDF 3) | Pure PHP — works on shared hosting. |
| Money maths | PHP `bcmath` (`bcadd`, `bcmul`, …) | No extra package. Works on PHP 8.3 and 8.4. |
| Build tooling | Node/Vite — **local only** | Assets compiled locally and uploaded; Node is never needed on the server. |

No REST API, no SPA framework, no microservices, no queues.

## 2. Style: Modular Monolith (lightweight)
One Laravel app. Livewire components handle UI state and delegate business logic to plain PHP classes:

```
Livewire component  ──►  Action (writes, transaction)  ──►  Models
        │                        │
        └──► QuotationCalculationService (pure maths, no DB)
                                 └──► DocumentNumberService (row-locked sequence)
PDF route/controller ──► PdfService ──► resources/views/pdf/quotation.blade.php
```

Rules:
- Livewire components: validation of input shape, UI state, calling actions. No financial maths beyond calling the calculation service for live previews.
- `QuotationCalculationService`: pure, stateless, unit-tested. The **same** service produces the live preview and the saved totals; saved totals are always recomputed server-side on save.
- `SaveQuotation` action: validates business rules, recalculates, assigns number (on create), writes quotation + items in one DB transaction.
- `DocumentNumberService`: locks the settings row (`SELECT … FOR UPDATE`) inside the transaction, increments the counter; `quotations.quotation_number` has a UNIQUE index as a backstop.
- `PdfService`: renders the PDF from **saved** quotation data only.
- Authorisation via Policies (`QuotationPolicy`, etc.) and a `manage-settings` gate.

No repositories, DTO layers, interfaces or event buses — not justified at this size.

## 3. Folder Structure (planned — created only as each phase needs it)
```
app/
  Actions/Quotations/SaveQuotation.php
  Enums/            QuotationStatus, DiscountMode, DiscountType, UserRole
  Http/Controllers/ QuotationPdfController.php   (stream/download)
  Livewire/
    Dashboard/      Dashboard.php
    Customers/      Index, Form
    Products/       Index, Form
    Quotations/     Index, Builder, Show
    Settings/       CompanySettings.php
  Models/           User, CompanySetting, Customer, Category, Product, Quotation, QuotationItem
  Policies/         QuotationPolicy (+ others only if roles require)
  Services/         QuotationCalculationService, DocumentNumberService, PdfService
resources/views/
  layouts/          app (sidebar), guest
  components/       shared Blade UI (status badge, money, empty state, confirm modal)
  livewire/         views per module
  pdf/              quotation.blade.php
database/migrations, seeders (admin user, default settings)
tests/Feature, tests/Unit
docs/
```
Livewire 4 defaults to single-file components; this project uses **class-based** components (`make:livewire --class`) to match the structure above.

## 4. File Uploads
Company logo: validated `image|mimes:png,jpg,jpeg,webp|max:2048`, stored with a random filename on a dedicated `uploads` disk rooted at `public/uploads` (avoids the `storage:link` symlink, which some cPanel hosts block). DomPDF reads the logo via its local file path. SVG is not accepted (XSS risk, poor DomPDF support).

## 5. Testing
- PHPUnit (starter kit default).
- Test database: a dedicated MySQL schema (e.g. `quotation_system_test`). `pdo_sqlite` is **not enabled** locally, and MySQL is needed anyway to exercise row locking for numbering.

## 6. Hosting (cPanel) Considerations
| Concern | Approach |
|---------|----------|
| Document root must be `/public` | Point the (sub)domain document root to `…/public`; if impossible, deploy app outside `public_html` and place only `public/` contents inside it with adjusted `index.php` paths. |
| No Node.js on host | `npm run build` locally; upload `public/build`. |
| Composer/SSH may be unavailable | Upload `vendor/` built with `composer install --no-dev --optimize-autoloader` against the host PHP version. |
| Symlinks blocked | Use `public/uploads` disk (see §4). |
| PHP extensions | Required: `bcmath, ctype, curl, dom, fileinfo, gd, mbstring, openssl, pdo_mysql, tokenizer, xml, zip`; `intl` recommended. Verify in cPanel "Select PHP Version". |
| PHP version | Must be ≥ 8.3 for Laravel 13. Confirm before Phase 1 completes. |
| Queues / workers | Not used (`QUEUE_CONNECTION=sync`). |
| Cron | Not required unless automatic expiry is approved (would use one `schedule:run` cron). |
| Sessions/cache | `database` driver (no Redis). |
| DomPDF memory | Keep templates simple, compress logo; `memory_limit` ≥ 128M. |
| MySQL vs MariaDB | Schema avoids engine-specific features; utf8mb4. |
