# cPanel Shared Hosting Deployment Guide

This application is designed to run on standard cPanel shared hosting with **no Node.js**, **no Redis**, **no queue workers**, and **no `storage:link` symlink** required.

---

## 1. Hosting Prerequisites

Verify these settings in cPanel before uploading:

- **PHP Version**: **8.3 or 8.4** (cPanel → *Select PHP Version* or *MultiPHP Manager*).
- **Required PHP Extensions**:
  `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip` (`intl` recommended).
- **PHP Limits**: `memory_limit >= 128M` (recommended `256M` for DomPDF), `upload_max_filesize >= 8M`, `post_max_size >= 8M`.
- **Database**: MySQL 8.0+ or MariaDB 10.6+ with InnoDB and `utf8mb4_unicode_ci`.
- **HTTPS**: AutoSSL / Let's Encrypt enabled on the domain or subdomain.

---

## 2. Prepare the Production Build Locally

Node.js is only needed on your local machine. Run these commands from the project root:

```bash
# 1. Compile production CSS/JS assets into public/build
npm ci
npm run build

# 2. Install production-only PHP dependencies with an optimized autoloader
#    (Ensure your local PHP version matches or is compatible with the host PHP version)
composer install --no-dev --optimize-autoloader
```

> **Note:** After packaging for upload, restore dev dependencies locally with `composer install` if you continue developing.

### Files to Upload
Upload the project directory **including** `vendor/` and `public/build/`, and **excluding**:
- `.env` (create fresh on the server)
- `.git/`
- `node_modules/`
- `tests/`
- `storage/logs/*.log`
- `storage/framework/cache/data/*`, `storage/framework/sessions/*`, `storage/framework/views/*`

Ensure `public/uploads/.htaccess` **is included** — it prevents script execution in the logo upload folder.

---

## 3. Configure Document Root in cPanel

### Option A — Point Document Root to `/public` (Recommended)
1. Upload the app to e.g. `/home/<cpanel-user>/quotation-app/`.
2. In cPanel → *Domains*, set the (sub)domain's **Document Root** to:
   `/home/<cpanel-user>/quotation-app/public`

### Option B — Fixed `public_html` (Fallback if Document Root cannot be changed)
1. Upload the app **outside** `public_html`, e.g. `/home/<cpanel-user>/quotation-app/`.
2. Move the contents of `/home/<cpanel-user>/quotation-app/public/` into `/home/<cpanel-user>/public_html/`.
3. Update `/home/<cpanel-user>/public_html/index.php` so the three paths point to `../quotation-app/`:
   - `require __DIR__.'/../quotation-app/vendor/autoload.php';`
   - `$app = require_once __DIR__.'/../quotation-app/bootstrap/app.php';`
   - maintenance file: `__DIR__.'/../quotation-app/storage/framework/maintenance.php'`
4. Ensure `public_html/uploads/.htaccess` exists and set `public_html/uploads` writable (`755`).

---

## 4. Database & Production `.env`

1. In cPanel → *MySQL Databases*:
   - Create a database (e.g. `cpaneluser_quotations`).
   - Create a database user with a strong password and grant **ALL PRIVILEGES** on that database.
2. Copy `.env.example` to `.env` inside the app folder and set:

```dotenv
APP_NAME="Your Company Quotations"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://quotes.yourdomain.com
APP_TIMEZONE=Asia/Colombo

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cpaneluser_quotations
DB_USERNAME=cpaneluser_dbuser
DB_PASSWORD="STRONG_DB_PASSWORD"

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync

MAIL_MAILER=smtp
MAIL_HOST=mail.yourdomain.com
MAIL_PORT=465
MAIL_SCHEME=smtps
MAIL_USERNAME=noreply@yourdomain.com
MAIL_PASSWORD="STRONG_MAIL_PASSWORD"
MAIL_FROM_ADDRESS="noreply@yourdomain.com"
MAIL_FROM_NAME="${APP_NAME}"

ADMIN_NAME="Administrator"
ADMIN_EMAIL="admin@yourdomain.com"
ADMIN_PASSWORD="STRONG_INITIAL_ADMIN_PASSWORD"
```

---

## 5. Run Migrations, Seeder & Optimization

Using cPanel **Terminal** (or SSH) from the application directory:

```bash
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force
php artisan optimize
```

> **Security tip:** Once `AdminUserSeeder` has created the initial admin account, remove `ADMIN_PASSWORD` from `.env` (or leave it blank) and have the admin verify or update their password in Settings.

### Folder Permissions
Ensure the web server can write to:
- `storage/` (`775` / `755` depending on cPanel PHP handler)
- `bootstrap/cache/` (`775` / `755`)
- `public/uploads/` (`755`)

---

## 6. Post-Deployment Verification Checklist

- [ ] Site loads over **HTTPS** with no mixed-content warnings.
- [ ] `GET /register` returns **404** (self-registration disabled).
- [ ] Admin can sign in and access **Company Settings** (`/settings/company`).
- [ ] Uploading a company logo saves under `public/uploads/logos/` and displays correctly.
- [ ] Creating a customer, product, and quotation issues `QT-00001`.
- [ ] **Preview PDF** and **Download PDF** generate valid A4 PDFs with the company logo.
- [ ] Response headers include `X-Frame-Options: SAMEORIGIN` and `X-Content-Type-Options: nosniff`.
- [ ] `APP_DEBUG=false` is confirmed (test a nonexistent URL — generic 404 page, no stack trace).

---

## 7. Deploying Future Updates

```bash
php artisan down
# Upload updated files (including freshly built public/build/ and vendor/)
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan up
```
