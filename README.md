# Quotation Management System

A lightweight, single-company web application for managing customers, product catalogues, and professional PDF quotations — built with Laravel 13, Livewire 4, Tailwind CSS 4, MySQL 8, and DomPDF, designed to run cleanly on standard cPanel shared hosting.

## Features

- **Authentication & Roles**: Admin and Staff roles, self-registration disabled, inactive users blocked at login and active sessions terminated, seeded initial administrator from `.env`.
- **Company Settings** *(Admin only)*: Company profile, logo upload (PNG/JPG/WebP on `public/uploads`, no symlink needed), default currency (`LKR`), quotation prefix with row-locked sequential numbering (`QT-00001`), validity days, default terms, and configurable tax settings.
- **Customer Management**: Full CRUD, search across name/company/phone/email, detail modal, soft deletes, and inline customer creation inside the quotation builder.
- **Product Catalogue**: Categories management, product CRUD, unique optional SKU, search & category/status filters, archive/activate toggle, and soft deletes.
- **Quotation Builder**: Searchable customer picker, active-only catalogue product search with automatic snapshotting & unit price override, custom line items, live `bcmath` preview, and single-transaction save.
- **Discounts & Tax**: Mutually exclusive discount modes (`No Discount`, `Individual Product Discount`, `Overall Quotation Discount` — percentage or fixed), tax-exclusive calculations with half-up 2-decimal `bcmath` rounding, and optional per-quotation tax override.
- **PDF Generation**: Corporate A4 PDF template via `barryvdh/laravel-dompdf` with company logo, snapshotted customer/item details, financial summary, notes/terms, and signature block — supports inline preview, download, and print.
- **Quotation History & Status Workflow**: Paginated history with search, status, and date-range filters; explicit workflow transitions (`Draft → Sent → Accepted | Rejected | Expired`); draft-only editing; Admin-only soft deletes (numbers are never reused).
- **Dashboard**: Single-query aggregate KPI cards (Total, This Month, Pending, Accepted) and Recent Quotations table.

## Tech Stack

| Layer | Technology |
|-------|------------|
| PHP | 8.4 (minimum 8.3) with `bcmath` |
| Framework | Laravel 13 |
| UI | Blade + Livewire 4 + Flux UI (Free) + Tailwind CSS 4 |
| Database | MySQL 8 / MariaDB 10.6+ (`utf8mb4_unicode_ci`) |
| PDF | `barryvdh/laravel-dompdf` (DomPDF 3) |
| Build Tooling | Vite (local builds only; Node.js not required on production host) |

## Local Setup

1. **Install dependencies**:
   ```bash
   composer install
   npm install
   ```
2. **Configure environment**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your MySQL credentials (`DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) and initial administrator credentials (`ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`).
3. **Create databases** (`quotation_system` and `quotation_system_test` for PHPUnit) in MySQL (`utf8mb4_unicode_ci`), then migrate and seed:
   ```bash
   php artisan migrate --seed
   ```
4. **Build frontend assets**:
   ```bash
   npm run build
   ```
5. **Run the local server**:
   ```bash
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` and sign in with the seeded admin account.

## Verification & Quality Checks

Run the full check suite (Laravel Pint, PHPStan level 7, and PHPUnit):
```bash
composer test
```

Check dependencies for security advisories:
```bash
composer audit
```

## Documentation

- [Product Requirements (PRD)](docs/PRD.md)
- [Architecture](docs/Architecture.md)
- [Database Design](docs/Database.md)
- [Business Rules](docs/Business-Rules.md)
- [Development Phases](docs/Development-Phases.md)
- [Progress Log](docs/Progress.md)
- [cPanel Deployment Guide](docs/Deployment-cPanel.md)
