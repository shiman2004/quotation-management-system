# Product Requirements Document — Quotation Management System

## 1. Purpose
A lightweight, single-company web application that lets authorised staff manage customers and a product catalogue, build quotations with discounts and tax, and produce professional PDF quotations. It is **not** a CRM, ERP or accounting system.

## 2. Users
| Role | Description |
|------|-------------|
| Admin | Full access, including Company Settings and (if approved) user management. |
| Staff | Day-to-day quotation work: customers, products, quotations. |

> Role permissions are an open decision — see `Business-Rules.md` §7.

## 3. Modules and Scope

### 3.1 Dashboard
- Total quotations, quotations created this month, pending (Draft + Sent), accepted.
- Recent quotations list.
- "Create Quotation" quick action.
- No charts or analytics.

### 3.2 Customer Management
- Add, edit, view, search customers; select a customer while building a quotation (or create one inline).
- Fields: Name (required), Company (optional), Phone (required), Email (optional), Address (optional).

### 3.3 Product Catalogue
- Add, edit, view, search, filter by category, archive (Inactive) products.
- Fields: Name (required), SKU (optional, unique if given), Category (optional), Description, Unit, Selling Price (required), Status (Active/Inactive).
- Only Active products are selectable in the quotation builder.

### 3.4 Quotation Management
Workflow: Create → select/add customer → add catalogue products (searchable) or custom items → quantity → discount (per mode) → tax → live totals → save → preview → PDF.
- Dynamic add/remove item rows (Livewire).
- Product data is **snapshotted** into each item; catalogue edits never alter existing quotations.
- Unit price may be overridden per item.
- Custom items require no catalogue record.

### 3.5 Discounts
Mutually exclusive modes: **No Discount**, **Individual Product Discount**, **Overall Quotation Discount**. Each supports percentage or fixed amount. Full rules in `Business-Rules.md`.

### 3.6 Tax
Configurable enable/disable, tax name, default rate, optional per-quotation override. Prices are **tax-exclusive** by default.

### 3.7 PDF
Corporate-style quotation document: company block with logo, quotation meta (number, date, valid until, status), customer block, item table, financial summary, notes, terms, signature area. Actions: Preview, Download, Print.

### 3.8 Numbering & Status
- Auto-generated unique numbers: `{prefix}{5-digit sequence}` e.g. `QT-00001`; prefix configurable.
- Statuses: Draft, Sent, Accepted, Rejected, Expired — updated manually by authorised users.

### 3.9 Company Settings
Company name, logo, address, phone, email, website, tax registration no., currency (default LKR), quotation prefix, default validity days, default terms, tax name, default tax rate, tax enabled.

### 3.10 Authentication
Login, logout, password reset, profile/password change. Public self-registration **disabled** (internal business tool).

## 4. Non-Functional Requirements
- Runs on cPanel shared hosting (PHP + MySQL, no Node.js at runtime, no queue workers required).
- All financial calculations server-side with decimal-safe arithmetic; DB money columns are `DECIMAL`.
- Responsive (desktop, tablet, mobile); clean corporate UI (white/light grey, navy accent).
- Laravel security best practices (validation, authorisation, CSRF, hashed passwords, safe uploads).

## 5. Out of Scope
Invoicing, payments, inventory/stock, multi-company, multi-currency conversion, email sending of quotations, customer portal, REST API, charts/analytics, quotation versioning/revisions (unless later approved).
