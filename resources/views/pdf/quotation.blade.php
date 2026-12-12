<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $quotation->quotation_number }} — {{ $company->company_name }}</title>
    <style>
        @page {
            margin: 18mm 16mm 18mm 16mm;
        }

        body {
            font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            border-bottom: 2px solid #1e3a5f;
            padding-bottom: 12px;
        }

        .header-table td {
            vertical-align: top;
            padding-bottom: 12px;
        }

        .company-logo {
            max-height: 54px;
            max-width: 180px;
            margin-bottom: 6px;
        }

        .company-name {
            font-size: 15pt;
            font-weight: bold;
            color: #1e3a5f;
            margin: 0 0 4px 0;
        }

        .company-details {
            font-size: 8.5pt;
            color: #475569;
            line-height: 1.4;
        }

        .doc-title {
            font-size: 20pt;
            font-weight: bold;
            color: #1e3a5f;
            letter-spacing: 1px;
            text-align: right;
            margin: 0 0 8px 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.8pt;
        }

        .meta-table td {
            padding: 2px 0;
        }

        .meta-label {
            color: #64748b;
            text-align: right;
            padding-right: 10px;
        }

        .meta-value {
            font-weight: bold;
            color: #0f172a;
            text-align: right;
            white-space: nowrap;
        }

        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            border-radius: 3px;
            background-color: #e2e8f0;
            color: #1e293b;
        }

        .customer-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        .customer-box td {
            padding: 10px 14px;
            vertical-align: top;
        }

        .section-label {
            font-size: 8pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #1e3a5f;
            margin-bottom: 4px;
        }

        .customer-name {
            font-size: 11pt;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            font-size: 9pt;
        }

        .items-table thead {
            display: table-header-group;
        }

        .items-table th {
            background-color: #1e3a5f;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 8px 8px;
            font-size: 8.5pt;
            border: 1px solid #1e3a5f;
        }

        .items-table th.num,
        .items-table td.num {
            text-align: right;
            white-space: nowrap;
        }

        .items-table td {
            padding: 8px 8px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }

        .items-table tr {
            page-break-inside: avoid;
        }

        .items-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .item-name {
            font-weight: bold;
            color: #0f172a;
        }

        .item-sku {
            font-size: 8pt;
            color: #64748b;
        }

        .item-desc {
            font-size: 8.3pt;
            color: #475569;
            margin-top: 2px;
        }

        .summary-layout {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            page-break-inside: avoid;
        }

        .summary-layout td {
            vertical-align: top;
        }

        .notes-col {
            width: 56%;
            padding-right: 18px;
            font-size: 8.8pt;
            color: #334155;
        }

        .totals-col {
            width: 44%;
        }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.2pt;
        }

        .totals-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #e2e8f0;
        }

        .totals-table td.amount {
            text-align: right;
            font-weight: bold;
            white-space: nowrap;
        }

        .totals-table tr.discount-row td.amount {
            color: #b91c1c;
        }

        .totals-table tr.grand-total td {
            background-color: #1e3a5f;
            color: #ffffff;
            font-size: 10.5pt;
            font-weight: bold;
            border-bottom: none;
            padding: 8px 8px;
        }

        .notes-block {
            margin-bottom: 10px;
        }

        .notes-text {
            white-space: pre-line;
            margin: 2px 0 0 0;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 32px;
            page-break-inside: avoid;
        }

        .signature-table td {
            width: 46%;
            vertical-align: bottom;
        }

        .signature-line {
            border-top: 1px solid #64748b;
            padding-top: 6px;
            font-size: 8.5pt;
            color: #475569;
        }

        .footer-note {
            margin-top: 22px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 8pt;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    {{-- Header: Company Block + Quotation Meta --}}
    <table class="header-table">
        <tr>
            <td style="width: 58%;">
                @if ($logoDataUri)
                    <img src="{{ $logoDataUri }}" alt="{{ $company->company_name }}" class="company-logo"><br>
                @endif
                <div class="company-name">{{ $company->company_name }}</div>
                <div class="company-details">
                    @if (filled($company->address))
                        {!! nl2br(e($company->address)) !!}<br>
                    @endif
                    @if (filled($company->phone))
                        Phone: {{ $company->phone }}
                    @endif
                    @if (filled($company->email))
                        @if (filled($company->phone)) | @endif
                        Email: {{ $company->email }}
                    @endif
                    @if (filled($company->website))
                        <br>{{ $company->website }}
                    @endif
                    @if (filled($company->tax_registration_no))
                        <br>Tax Reg. No.: {{ $company->tax_registration_no }}
                    @endif
                </div>
            </td>
            <td style="width: 42%;">
                <div class="doc-title">QUOTATION</div>
                <table class="meta-table">
                    <tr>
                        <td class="meta-label">Quotation No.:</td>
                        <td class="meta-value">{{ $quotation->quotation_number }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Date:</td>
                        <td class="meta-value">{{ $quotation->quotation_date->format('d M Y') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Valid Until:</td>
                        <td class="meta-value">{{ $quotation->valid_until->format('d M Y') }}</td>
                    </tr>
                    <tr>
                        <td class="meta-label">Status:</td>
                        <td class="meta-value">
                            <span class="status-badge">{{ $quotation->status->label() }}</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Customer Block (Snapshotted) --}}
    <table class="customer-box">
        <tr>
            <td>
                <div class="section-label">Prepared For</div>
                <div class="customer-name">{{ $quotation->customer_name }}</div>
                @if (filled($quotation->customer_company))
                    <div>{{ $quotation->customer_company }}</div>
                @endif
                <div class="company-details">
                    Phone: {{ $quotation->customer_phone }}
                    @if (filled($quotation->customer_email))
                        | Email: {{ $quotation->customer_email }}
                    @endif
                    @if (filled($quotation->customer_address))
                        <br>{!! nl2br(e($quotation->customer_address)) !!}
                    @endif
                </div>
            </td>
        </tr>
    </table>

    {{-- Line Items Table --}}
    @php($showLineDiscount = $quotation->discount_mode === \App\Enums\DiscountMode::Line)
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: {{ $showLineDiscount ? '37%' : '47%' }};">Item &amp; Description</th>
                <th style="width: 10%;">Unit</th>
                <th class="num" style="width: 10%;">Qty</th>
                <th class="num" style="width: 14%;">Unit Price</th>
                @if ($showLineDiscount)
                    <th class="num" style="width: 11%;">Discount</th>
                @endif
                <th class="num" style="width: 13%;">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($quotation->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <div class="item-name">{{ $item->product_name }}</div>
                        @if (filled($item->product_code))
                            <div class="item-sku">SKU: {{ $item->product_code }}</div>
                        @endif
                        @if (filled($item->description))
                            <div class="item-desc">{{ $item->description }}</div>
                        @endif
                    </td>
                    <td>{{ $item->unit }}</td>
                    <td class="num">{{ number_format((float) $item->quantity, 2) }}</td>
                    <td class="num">{{ number_format((float) $item->unit_price, 2) }}</td>
                    @if ($showLineDiscount)
                        <td class="num">
                            @if (bccomp($item->line_discount, '0', 2) > 0)
                                -{{ number_format((float) $item->line_discount, 2) }}
                                @if ($item->discount_type === \App\Enums\DiscountType::Percent)
                                    <br><span class="item-sku">({{ number_format((float) $item->discount_value, 2) }}%)</span>
                                @endif
                            @else
                                &mdash;
                            @endif
                        </td>
                    @endif
                    <td class="num"><strong>{{ number_format((float) $item->line_total, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Notes, Terms & Financial Summary --}}
    <table class="summary-layout">
        <tr>
            <td class="notes-col">
                @if (filled($quotation->notes))
                    <div class="notes-block">
                        <div class="section-label">Notes</div>
                        <div class="notes-text">{{ $quotation->notes }}</div>
                    </div>
                @endif

                @if (filled($quotation->terms))
                    <div class="notes-block">
                        <div class="section-label">Terms &amp; Conditions</div>
                        <div class="notes-text">{{ $quotation->terms }}</div>
                    </div>
                @endif
            </td>
            <td class="totals-col">
                <table class="totals-table">
                    <tr>
                        <td>Subtotal</td>
                        <td class="amount">{{ $quotation->currency_code }} {{ number_format((float) $quotation->subtotal, 2) }}</td>
                    </tr>

                    @if (bccomp($quotation->discount_total, '0', 2) > 0)
                        <tr class="discount-row">
                            <td>
                                @if ($quotation->discount_mode === \App\Enums\DiscountMode::Overall && $quotation->overall_discount_type === \App\Enums\DiscountType::Percent)
                                    Overall Discount ({{ number_format((float) $quotation->overall_discount_value, 2) }}%)
                                @elseif ($quotation->discount_mode === \App\Enums\DiscountMode::Line)
                                    Item Discounts
                                @else
                                    Overall Discount
                                @endif
                            </td>
                            <td class="amount">-{{ $quotation->currency_code }} {{ number_format((float) $quotation->discount_total, 2) }}</td>
                        </tr>
                    @endif

                    @if ($quotation->tax_enabled)
                        @if (bccomp($quotation->discount_total, '0', 2) > 0)
                            <tr>
                                <td>Taxable Amount</td>
                                <td class="amount">{{ $quotation->currency_code }} {{ number_format((float) $quotation->taxable_amount, 2) }}</td>
                            </tr>
                        @endif

                        <tr>
                            <td>{{ $quotation->tax_name ?? 'Tax' }} ({{ number_format((float) $quotation->tax_rate, 2) }}%)</td>
                            <td class="amount">{{ $quotation->currency_code }} {{ number_format((float) $quotation->tax_amount, 2) }}</td>
                        </tr>
                    @endif

                    <tr class="grand-total">
                        <td>Grand Total</td>
                        <td class="amount">{{ $quotation->currency_code }} {{ number_format((float) $quotation->grand_total, 2) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Signature Area --}}
    <table class="signature-table">
        <tr>
            <td>
                <div class="signature-line">
                    <strong>Authorized Signature</strong><br>
                    {{ $company->company_name }}
                </div>
            </td>
            <td style="width: 8%;"></td>
            <td>
                <div class="signature-line">
                    <strong>Customer Acceptance</strong><br>
                    Signature, Name &amp; Date
                </div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        {{ $company->company_name }} &middot; Quotation {{ $quotation->quotation_number }} &middot; Valid until {{ $quotation->valid_until->format('d M Y') }}
    </div>
</body>
</html>
