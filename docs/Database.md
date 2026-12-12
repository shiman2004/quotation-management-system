# Database Design

MySQL 8 / MariaDB 10.6+, InnoDB, `utf8mb4_unicode_ci`. Money = `DECIMAL(14,2)` (totals) or `DECIMAL(12,2)` (unit values). Never `FLOAT`.

> Status: **proposed** (Phase 0). Tables are created in the phase that needs them.

## 1. Relationships
```mermaid
erDiagram
    users ||--o{ quotations : creates
    customers ||--o{ quotations : has
    quotations ||--|{ quotation_items : contains
    products |o--o{ quotation_items : "optional source"
    categories |o--o{ products : groups
```
`company_settings` is a single-row table (no relations).

## 2. Tables

### users (starter kit + additions)
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| name | varchar(255) | |
| email | varchar(255) | unique |
| password | varchar(255) | bcrypt/argon hash |
| role | varchar(20) | `admin` / `staff` (enum in PHP) — *pending decision* |
| is_active | boolean | default true; inactive users cannot log in |
| remember_token, email_verified_at, timestamps | | starter kit |

### company_settings (single row)
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| company_name | varchar(255) | |
| logo_path | varchar(255) null | relative to `uploads` disk |
| address | text null | |
| phone, email, website | varchar null | |
| tax_registration_no | varchar(100) null | |
| currency_code | char(3) | default `LKR` |
| quotation_prefix | varchar(10) | default `QT-` |
| next_quotation_number | int unsigned | default 1; row-locked when issuing numbers |
| default_validity_days | smallint unsigned | default 30 |
| default_terms | text null | |
| tax_enabled | boolean | default false |
| tax_name | varchar(30) | default `VAT` |
| default_tax_rate | decimal(5,2) | default 0.00 — no assumed rate |
| allow_tax_override | boolean | default true |
| timestamps | | |

### customers
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| name | varchar(255) | required, indexed |
| company_name | varchar(255) null | |
| phone | varchar(30) | required, indexed |
| email | varchar(255) null | |
| address | text null | |
| timestamps, deleted_at | | soft deletes |

### categories
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| name | varchar(100) | unique |
| timestamps | | |

### products
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| category_id | FK null → categories | `nullOnDelete` |
| name | varchar(255) | required, indexed |
| sku | varchar(50) null | unique |
| description | text null | |
| unit | varchar(30) | e.g. Piece, Hour, Day, Service |
| selling_price | decimal(12,2) | ≥ 0 |
| is_active | boolean | default true; "archive" = inactive |
| timestamps, deleted_at | | soft deletes |
Index: (`is_active`, `category_id`).

### quotations
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| quotation_number | varchar(30) | **unique** |
| customer_id | FK → customers | `restrictOnDelete` |
| created_by | FK → users | `restrictOnDelete` |
| status | varchar(20) | draft/sent/accepted/rejected/expired; indexed |
| quotation_date | date | indexed |
| valid_until | date | |
| customer_name, customer_company, customer_phone, customer_email, customer_address | snapshot | *pending decision* (recommended) |
| currency_code | char(3) | copied from settings |
| discount_mode | varchar(10) | `none` / `line` / `overall` |
| overall_discount_type | varchar(10) null | `percent` / `fixed` |
| overall_discount_value | decimal(12,2) | default 0 |
| subtotal | decimal(14,2) | Σ line gross |
| discount_total | decimal(14,2) | |
| taxable_amount | decimal(14,2) | subtotal − discount_total |
| tax_enabled | boolean | snapshot |
| tax_name | varchar(30) null | snapshot |
| tax_rate | decimal(5,2) | snapshot / override |
| tax_amount | decimal(14,2) | |
| grand_total | decimal(14,2) | |
| notes | text null | |
| terms | text null | defaults from settings |
| timestamps, deleted_at | | soft deletes |

### quotation_items
| Column | Type | Notes |
|--------|------|-------|
| id | bigint PK | |
| quotation_id | FK → quotations | `restrictOnDelete` (quotations are only soft-deleted) |
| product_id | FK null → products | null = custom item; `nullOnDelete` |
| sort_order | smallint unsigned | |
| product_name | varchar(255) | snapshot |
| product_code | varchar(50) null | snapshot |
| description | text null | snapshot |
| unit | varchar(30) | snapshot |
| quantity | decimal(12,2) | > 0 |
| unit_price | decimal(12,2) | snapshot or override, ≥ 0 |
| discount_type | varchar(10) null | `percent` / `fixed` (line mode only) |
| discount_value | decimal(12,2) | default 0 |
| line_gross | decimal(14,2) | qty × unit_price |
| line_discount | decimal(14,2) | |
| line_total | decimal(14,2) | gross − discount |
| timestamps | | |

### Framework tables
`sessions`, `cache`, `cache_locks`, `jobs`, `password_reset_tokens` (from Laravel defaults; database session/cache drivers).

## 3. Deletion Policy
- Quotations and customers: soft delete only; customers with quotations cannot be hard-deleted (FK restrict).
- Products: archived via `is_active`; soft delete available; items keep snapshots regardless.
- No cascade deletes on historical data.
