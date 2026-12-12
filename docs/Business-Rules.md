# Business Rules

Items marked **[PENDING]** need business confirmation; the stated default is used until confirmed.

## 1. Arithmetic
- All calculations server-side with `bcmath` string arithmetic.
- Rounding: **half-up to 2 decimals at each step** (line gross, line discount, overall discount, tax). Totals are sums of rounded values.
- Frontend totals are previews only; they are recomputed on save and never trusted.

## 2. Calculation Order (tax-exclusive prices)
```
line_gross     = round(quantity × unit_price)
line_discount  = per discount mode (below)
line_total     = line_gross − line_discount
subtotal       = Σ line_gross
discount_total = Σ line_discount   (line mode)  | overall discount (overall mode) | 0 (none)
taxable_amount = subtotal − discount_total
tax_amount     = tax_enabled ? round(taxable_amount × tax_rate / 100) : 0
grand_total    = taxable_amount + tax_amount
```

## 3. Discounts
Exactly one mode per quotation: `none`, `line`, `overall`.

| Mode | Rule |
|------|------|
| none | All discount fields ignored and stored as 0/null. |
| line | Each item may have `percent` or `fixed`. Percent: 0–100, `round(line_gross × pct / 100)`. Fixed: amount **per line** (not per unit), must be ≤ line_gross. Overall discount fields must be empty. |
| overall | One `percent` (0–100) or `fixed` (≤ subtotal) discount on the subtotal. Item discount fields must be empty. |

- Submitting both line and overall discounts is rejected by backend validation.
- No total, line total or taxable amount may be negative.
- Negative discount values are rejected.

## 4. Tax
- Prices are **tax-exclusive** by default. **[PENDING]** confirm with business.
- No hardcoded rate; default rate comes from Company Settings (initially 0.00, tax disabled).
- Each quotation snapshots `tax_enabled`, `tax_name`, `tax_rate` at save time; later settings changes do not affect saved quotations.
- Per-quotation rate override allowed when `allow_tax_override` is on. **[PENDING]** who may override (all users vs admin).
- Tax rate validation: 0–100, 2 decimals.
- Applicable tax rules (e.g. Sri Lankan VAT/SSCL) must be confirmed by the business/accountant before production.

## 5. Product Snapshot
- On selecting a product, copy name, SKU, description, unit, selling price into the item. Fields remain editable on the item (price override).
- Catalogue edits never change existing quotation items.
- Custom items: `product_id = null`, user enters all fields.
- Only active products are selectable.

## 6. Quotation Numbering
- Format: `{prefix}{sequence padded to 5 digits}`, e.g. `QT-00001`. Sequence grows past 99999 naturally (`QT-100000`).
- Number assigned **when the quotation is first saved** (including drafts), inside the save transaction, by locking the settings row and incrementing `next_quotation_number`. UNIQUE index guarantees no duplicates.
- Changing the prefix affects only new quotations; the counter continues (no reset).
- Numbers are never reused; deleted quotations leave gaps. **[PENDING]** acceptable?
- Yearly reset (e.g. `QT-2026-0001`)? **[PENDING]** default: no reset.

## 7. Users & Roles **[PENDING]**
Proposed default:
| Action | Admin | Staff |
|--------|:----:|:----:|
| Company settings | ✔ | ✘ |
| Customers / products CRUD | ✔ | ✔ |
| Create/edit quotations | ✔ | ✔ |
| View all quotations | ✔ | ✔ (or own only?) |
| Change status | ✔ | ✔ |
| Delete quotations | ✔ | ✘ |
| Manage users | ✔ (simple list/create/deactivate) | ✘ |
- Self-registration disabled; first admin created by seeder.
- Is a minimal user-management screen in scope, or will users be created via seeder/command only?

## 8. Statuses
`draft → sent → accepted | rejected | expired` — manual changes by authorised users.
- **[PENDING]** Editing allowed only in Draft (recommended) or also in Sent? Accepted/Rejected/Expired = locked.
- **[PENDING]** Automatic expiry when `valid_until` passes (needs cron) vs manual only (default).
- Pending (dashboard) = Draft + Sent.

## 9. Customer Data on Quotations **[PENDING]**
Recommended: snapshot customer name/company/phone/email/address onto the quotation at save, so old PDFs don't change if the customer record is edited (same principle as product snapshots).
Company details on PDFs use **current** settings (not snapshotted) unless the business requires otherwise.

## 10. Dates & Currency
- `quotation_date` defaults to today; `valid_until` = date + `default_validity_days` (editable, must be ≥ date).
- Currency from settings (default LKR), displayed as `LKR 1,234.50`. Single currency only.
- Quantities: decimals allowed (2 dp, e.g. 1.5 hours), must be > 0.
