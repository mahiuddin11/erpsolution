@extends('backend.layouts.master')
@section('title')
    Sale - {{ $title }}
@endsection

@section('styles')
    <style>
        /* =====================================================================
                   WTBL Official Pad (header / footer / watermark)
                   Images live in: public/backend/pad/
                     wtb-logo.png, iso-certification.jpeg, pad-watermark.png
                   ===================================================================== */
        :root {
            /* 1 "pad inch". On screen = 96px. When printing it becomes 1/8.27 of the
                       page width, so the pad keeps its real A4 size even if the admin theme
                       (Bootstrap print css) shrinks the page to fit. */
            --u: 96px;
            --pad-header-h: calc(var(--u) * 1.2);
            /* space reserved for the header on every printed page */
            --pad-footer-h: calc(var(--u) * 1.2);
            /* space reserved for the footer on every printed page */
            --pad-side: calc(var(--u) * 0.25);
            /* left / right margin of the invoice content (matches pad) */
        }

        @media print {
            :root {
                --u: calc(100vw / 8.27);
            }
        }

        .invoice-container {
            position: relative;
            margin: 0 auto;
            background: #fff;
            padding: 0;
            border: 1px solid #ddd;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* Main content area that will push footer down (screen) */
        .invoice-content {
            flex: 1;
            position: relative;
            z-index: 1;
        }

        /* ---------- Pad : watermark ---------- */
        .pad-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: calc(var(--u) * 6.15);
            z-index: 0;
            user-select: none;
            pointer-events: none;
        }

        .pad-watermark img {
            width: 100%;
            height: auto;
            display: block;
        }

        /* ---------- Pad : header ---------- */
        .pad-header {
            position: relative;
            height: var(--pad-header-h);
            background: #fff;
            z-index: 2;
            flex-shrink: 0;
        }

        .pad-header-sheet {
            position: relative;
            width: calc(var(--u) * 8.27);
            max-width: 100%;
            height: 100%;
            margin: 0 auto;
        }

        .pad-header-sheet>* {
            position: absolute;
        }

        .pad-logo {
            left: calc(var(--u) * .55);
            top: calc(var(--u) * .19);
            width: calc(var(--u) * 1.23);
            height: auto;
        }

        .pad-company {
            left: 0;
            right: 0;
            text-align: center;
            top: calc(var(--u) * .26);
            font: bold calc(var(--u) * .34)/1 'Times New Roman', Times, serif;
            color: #0070C0;
            white-space: nowrap;
        }

        .pad-tagline {
            left: 0;
            right: 0;
            text-align: center;
            top: calc(var(--u) * .78);
            font: italic bold calc(var(--u) * .18)/1 'Times New Roman', Times, serif;
            color: #002060;
            white-space: nowrap;
        }

        .pad-iso {
            left: calc(var(--u) * 6.98);
            top: calc(var(--u) * .21);
            width: calc(var(--u) * .72);
            height: auto;
        }

        .pad-bars {
            position: absolute;
            left: 0;
            right: 0;
            top: calc(var(--u) * 1.12);
            height: calc(var(--u) * .053);
            display: flex;
        }

        .pad-bars span {
            display: block;
            height: 100%;
        }

        .pad-bars span:nth-child(1) {
            width: 29.6%;
            background: #365F91;
        }

        .pad-bars span:nth-child(2) {
            width: 40.9%;
            background: #0070C0;
        }

        .pad-bars span:nth-child(3) {
            flex: 1;
            background: #00B0F0;
        }

        /* ---------- Pad : footer ---------- */
        /* Screen: fluid and readable. Print: exact A4 pad size (see @media print). */
        .pad-footer {
            position: relative;
            background: #fff;
            z-index: 2;
            flex-shrink: 0;
            margin-top: 20px;
            padding: 0 30px 16px;
        }

        .pad-footer-sheet {
            position: relative;
            width: 100%;
        }

        .pad-footer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            border-top: 1px solid #000;
            font-family: inherit;
            color: #000;
        }

        .pad-footer-grid div {
            padding: 4px 10px 0;
            font-size: 18px !important;
            line-height: 1.25 !important;
            white-space: nowrap;
        }

        .pad-footer-grid .pf-center {
            text-align: center;
        }

        .pad-footer-grid .pf-start {
            text-align: start;
        }

        .pad-footer-grid a {
            color: #007bff;
            font-weight: bold;
            text-decoration: none;
        }

        /* spacers only matter when printing */
        .pad-header-space,
        .pad-footer-space {
            display: none;
        }

        /* ---------- Layout table (keeps content clear of header/footer) ---------- */
        table.page-frame {
            width: 100%;
            margin: 0;
            border-collapse: collapse;
            border: none;
        }

        table.page-frame>thead>tr>td,
        table.page-frame>tbody>tr>td,
        table.page-frame>tfoot>tr>td {
            border: none !important;
            padding: 0 !important;
            background: transparent;
            vertical-align: top;
            font-size: inherit !important;
            line-height: inherit !important;
        }

        /* ---------- Invoice ---------- */
        /* Invoice Details Section */
        .invoice-details {
            margin-bottom: 20px;
        }

        .invoice-info {
            text-align: left;
        }

        .invoice-title-wrap {
            display: flex;
            justify-content: center;
        }

        /* Button Styling */
        .invoice-button {
            display: block;
            width: 220px;
            padding: 5px;
            background-color: #0f752c;
            color: #ffffff;
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            border: none;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .invoice-details,
        .supplier-customer,
        .product-table,
        .totals,
        .attachments {
            margin-bottom: 20px;
        }

        .supplier-customer {
            display: flex;
            justify-content: space-between;
        }

        .supplier,
        .customer {
            width: 48%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        /* Default - no borders for most tables */
        table th,
        table td {
            border: none;
            padding: 8px;
            text-align: left;
        }

        /* Only product table gets borders */
        .product-table table th,
        .product-table table td {
            border: 1px solid black;
        }

        /* table header / footer bg removed so the watermark shows through
                table th {
                    background-color: #f4f4f4;
                }
                */
        table th {
            background-color: transparent;
        }

        /* Remove borders from specific tables */
        .table-borderless,
        .table-borderless th,
        .table-borderless td {
            border: none !important;
        }

        .totals p,
        .attachments ul {
            margin-bottom: 10px;
        }

        .attachments ul {
            list-style-type: disc;
            padding-left: 20px;
        }

        .contact-info a {
            color: #007BFF;
            text-decoration: none;
        }

        .contact-info a:hover {
            text-decoration: underline;
        }

        .prepared-received-section {
            display: flex;
            justify-content: space-between;
            padding: 20px;
            border-top: 2px solid #ddd;
            margin-top: 20px;
        }

        .prepared-by,
        .received-by {
            flex: 1;
            padding: 10px;
        }

        .prepared-by h3,
        .received-by h3 {
            font-size: 18px;
            color: #333;
            margin-bottom: 10px;
            text-decoration: underline;
        }

        .custom-table {
            width: 100%;
            border-collapse: collapse;
        }

        .custom-table td {
            padding: 5px;
            font-size: 14px;
            color: #080808;
        }

        .custom-table td:first-child {
            font-weight: bold;
            width: 100px;
        }

        .signature-line {
            margin-top: 40px;
            font-size: 18px;
            font-weight: bold;
            text-align: left;
        }

        body {
            font-size: 24px;
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-size: 32px;
        }

        /* General table styles - no borders for info tables */
        table {
            font-size: 22px;
            border-collapse: collapse;
            border: none;
        }

        /* Product table specific borders */
        .product-table table {
            border: 2px solid black !important;
        }

        .product-table table td,
        .product-table table th {
            border: 1px solid black !important;
            font-size: 22px;
        }

        /* Remove borders from other tables */
        .table-borderless,
        .table-borderless td,
        .table-borderless th,
        .custom-table,
        .custom-table td,
        .custom-table th {
            border: none !important;
        }

        p,
        td,
        th {
            font-size: 22px;
        }

        .btn {
            font-size: 24px;
        }

        .invoice-container {
            font-size: 26px;
        }

        h1,
        h2,
        h3 {
            font-size: 34px;
        }

        p {
            font-size: 24px !important;
        }

        /* =====================================================================
                   PRINT  -  A4, header + footer + watermark repeat on EVERY page,
                   content flows between them and never overlaps.
                   ===================================================================== */
        @media print {

            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            @page {
                size: A4;
                margin: 0 !important;
            }

            html,
            body {
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 14px;
                background: #fff !important;
            }

            /* Make sure the admin layout does not clip / offset the invoice */
            .wrapper,
            .content-wrapper,
            .content,
            .container-fluid {
                overflow: visible !important;
                height: auto !important;
                min-height: 0 !important;
                transform: none !important;
                margin-left: 0 !important;
                padding: 0 !important;
            }

            .main-header,
            .main-sidebar,
            .main-footer,
            .content-header {
                display: none !important;
            }

            .invoice-container {
                display: block !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: none !important;
                overflow: visible !important;
            }

            .invoice-content {
                display: block !important;
            }

            /* ---- Pad header : fixed = printed on every page ---- */
            .pad-header {
                position: fixed !important;
                top: 0;
                left: 0;
                right: 0;
                margin: 0;
            }

            /* ---- Pad footer : fixed to the bottom of every page ---- */
            .pad-footer {
                position: fixed !important;
                bottom: 0;
                left: 0;
                right: 0;
                margin: 0;
            }

            /* ---- Pad watermark : every page, centred ---- */
            .pad-watermark {
                position: fixed !important;
                top: 50%;
                left: 50%;
            }

            /* ---- Spacers repeated by the layout table on every page ---- */
            .pad-header-space {
                display: block;
                height: var(--pad-header-h);
            }

            .pad-footer-space {
                display: block;
                height: var(--pad-footer-h);
            }

            table.page-frame {
                page-break-inside: auto !important;
            }

            table.page-frame>thead {
                display: table-header-group;
            }

            table.page-frame>tfoot {
                display: table-footer-group;
            }

            table.page-frame>tbody>tr {
                page-break-inside: auto !important;
                break-inside: auto !important;
            }

            table.page-frame>tbody>tr>td {
                padding: 0 var(--pad-side) !important;
            }

            /* Prevent content from being cut off */
            .invoice-details,
            .supplier-customer,
            .prepared-received-section,
            .attachments {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                margin-bottom: 15px !important;
            }

            /* Product table may continue on the next page, rows never split */
            .product-table {
                page-break-inside: auto !important;
                break-inside: auto !important;
                margin-bottom: 15px !important;
            }

            .product-table thead {
                display: table-header-group;
            }

            /* totals appear only once, after the last row */
            .product-table tfoot {
                display: table-row-group !important;
            }

            /* Table improvements for printing */
            table {
                page-break-inside: auto !important;
                border-collapse: collapse !important;
                width: 100% !important;
            }

            /* Only product table gets borders */
            .product-table table {
                border: 2px solid black !important;
            }

            /* Remove borders from all other tables */
            .table-borderless,
            .table-borderless td,
            .table-borderless th,
            .custom-table,
            .custom-table td,
            .custom-table th {
                border: none !important;
            }

            table tr {
                page-break-inside: avoid !important;
                page-break-after: auto !important;
            }

            /* Font size adjustments for better print readability */
            h1,
            h2,
            h3 {
                font-size: 30px !important;
                margin-bottom: 8px !important;
            }

            p,
            td,
            th {
                font-size: 22px !important;
                line-height: 1.3 !important;
            }

            /* Product table with borders */
            .product-table table td,
            .product-table table th {
                font-size: 20px !important;
                padding: 6px !important;
                border: 1px solid black !important;
            }

            /* All other tables without borders */
            .table-borderless td,
            .table-borderless th,
            .custom-table td,
            .custom-table th {
                border: none !important;
                font-size: 20px !important;
                padding: 6px !important;
            }

            ul,
            li {
                font-size: 20px !important;
            }

            /* Hide print button and other non-essential elements */
            .no-print,
            .btn,
            .card-header,
            .card {
                display: none !important;
            }

            /* Invoice button styling for print */
            .invoice-button {
                background-color: #0f752c !important;
                color: white !important;
                padding: 6px !important;
                margin: 8px auto !important;
                border-radius: 3px !important;
                width: 150px !important;
                text-align: center !important;
                font-size: 16px !important;
            }

            /* pull INVOICE title closer to the header line */
            .invoice-info .invoice-title-wrap {
                padding-top: 0 !important;
            }

            .invoice-info .invoice-button {
                margin-top: 0 !important;
                margin-bottom: 8px !important;
            }

            .invoice-details {
                margin-top: 0 !important;
            }

            /* less inner side padding so content uses the width */
            .invoice-content .px-3 {
                padding-left: 0 !important;
                padding-right: 0 !important;
            }

            /* Prepared/Received section */
            .prepared-received-section {
                margin-top: 20px !important;
                border-top: 2px solid #ddd !important;
                padding-top: 10px !important;
            }

            .attachments ul {
                margin-bottom: 10px !important;
            }

            /* Custom table styles */
            .custom-table td {
                font-size: 16px !important;
                padding: 3px !important;
            }

            /* Header logo starts exactly where the invoice content starts */
            .pad-logo {
                left: var(--pad-side);
            }

            /* Pad footer: exact pad size, sits a little lower on the page */
            .pad-footer {
                height: calc(var(--u) * 1.1);
                padding: 0;
            }

            .pad-footer-sheet {
                width: calc(var(--u) * 8.27);
                height: 100%;
                margin: 0 auto;
            }

            .pad-footer-grid {
                position: absolute;
                left: var(--pad-side);
                right: var(--pad-side);
                top: 0;
                width: auto;
                grid-template-columns: 1fr 1fr 1fr;
                border-top: calc(var(--u) * .0104) solid #000;
            }

            .pad-footer-grid div {
                padding: calc(var(--u) * .02) calc(var(--u) * .08) 0;
                font-size: calc(var(--u) * .15) !important;
                line-height: 1.25 !important;
            }
        }
    </style>
@endsection

@section('navbar-content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Sale</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                        @if (helper::roleAccess('sale.sale.index'))
                            <li class="breadcrumb-item"><a href="{{ route('sale.sale.index') }}">Sale</a></li>
                        @endif
                        <li class="breadcrumb-item active"><span>Sale List</span></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('admin-content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-default no-print">
                <div class="card-header">
                    <h3 class="card-title">Sales Invoice</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12">
                            <a onclick="printInvoice()" class="btn btn-default float-right my-2">
                                <i class="fas fa-print"></i> Print
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="invoice-container">
                <!-- Pad watermark (repeats on every printed page) -->
                <div class="pad-watermark">
                    <img src="{{ asset('/backend/pad/pad-watermark.png') }}" alt="">
                </div>

                <!-- Pad header (repeats on every printed page) -->
                <header class="pad-header">
                    <div class="pad-header-sheet">
                        <img class="pad-logo" src="{{ asset('/backend/pad/wtb-logo.png') }}" alt="WTB">
                        <div class="pad-company">Water Technology BD Limited</div>
                        <div class="pad-tagline">Value adding is our business</div>
                        <img class="pad-iso" src="{{ asset('/backend/pad/iso-certification.jpeg') }}" alt="ISO 9001:2015">
                    </div>
                    <div class="pad-bars"><span></span><span></span><span></span></div>
                </header>

                <!-- Main content wrapper -->
                <div class="invoice-content">
                    <table class="page-frame">
                        <thead>
                            <tr>
                                <td>
                                    <div class="pad-header-space"></div>
                                </td>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr>
                                <td>
                                    <div class="pad-footer-space"></div>
                                </td>
                            </tr>
                        </tfoot>
                        <tbody>
                            <tr>
                                <td>

                                    <section class="invoice-details px-3">
                                        <div class="invoice-info">
                                            <div class="pt-2 invoice-title-wrap">
                                                <div class="invoice-button">
                                                    <span style="font-size: 30px"><b>INVOICE</b></span>
                                                </div>
                                            </div>
                                            <table class="table-borderless"
                                                style="width: 100%; border-collapse: collapse; border: none;">
                                                <tr>
                                                    <td width="150px;"><strong>Date:</strong></td>
                                                    <td width="5px;"><strong>:</strong></td>
                                                    <td>{{ $invoice->date }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Invoice No:</strong></td>
                                                    <td><strong>:</strong></td>
                                                    <td>{{ $invoice->invoice_no ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Challan No:</strong></td>
                                                    <td><strong>:</strong></td>
                                                    <td>{{ str_replace('SV', 'CN', $invoice->invoice_no ?? 'N/A') }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>PO No:</strong></td>
                                                    <td><strong>:</strong></td>
                                                    <td>{{ $invoice->po_invoice }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>PO Date:</strong></td>
                                                    <td><strong>:</strong></td>
                                                    <td>{{ $invoice->po_date }}</td>
                                                </tr>
                                            </table>
                                        </div>
                                    </section>
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <section class="supplier-customer px-3">
                                        <div class="supplier" style="border-right: 1px solid;">
                                            <h5>Supplied By:</h5>
                                            <p><strong>{{ $companyInfo->company_name }}</strong></p>
                                            <p><strong>Office Address:</strong> {{ $companyInfo->address }}</p>
                                            <p><strong>Factory & Warehouse:</strong> {{ $invoice->branch->address ?? '' }}
                                            </p>
                                        </div>

                                        <div class="customer">
                                            <h5>Supplied For:</h5>
                                            <p><strong>Customer:</strong>
                                                {{ optional(optional($invoice->customer)->accountable)->co_name ?? ($invoice->customer->account_name ?? '') }}
                                            </p>
                                            <p><strong>Address:</strong>
                                                {{ optional(optional($invoice->customer)->accountable)->address ?? '' }}
                                            </p>
                                        </div>
                                    </section>
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <section class="product-table no-page-break px-3">
                                        <table>
                                            <thead>
                                                <tr>
                                                    <th>SN</th>
                                                    <th>Product Name</th>
                                                    <th>Quantity</th>
                                                    <th>Vat</th>
                                                    <th>Unit Price (Tk)</th>
                                                    <th>Total Price (Tk)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @php
                                                    $totalQty = 0;
                                                    $totalUp = 0;
                                                    $totalPrice = 0;
                                                @endphp

                                                @foreach ($invoice->details as $detail)
                                                    @php
                                                        $totalQty += $detail->qty;
                                                        $totalUp += $detail->rate;
                                                        $totalPrice += $detail->price;
                                                        $subtotal = number_format($totalPrice, 2);
                                                    @endphp
                                                    <tr>
                                                        <td>{{ $loop->iteration }}</td>
                                                        <td>{{ $detail->product->name ?? 'N/A' }}</td>
                                                        <td class="text-center">{{ $detail->qty ?? 'N/A' }}
                                                            {{ optional(optional(optional($detail)->product)->unit)->name ?? 'N/A' }}
                                                        </td>
                                                        <td class="text-center">{{ $detail->vat ?? '0' }}</td>
                                                        <td class="text-right">{{ number_format($detail->rate, 2) ?? '0' }}
                                                        </td>
                                                        <td class="text-right">
                                                            {{ number_format($detail->price, 2) ?? 'N/A' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="1" style="text-align: center">TOTAL</th>
                                                    <th class="text-right"></th>
                                                    <th class="text-center">{{ number_format($totalQty, 2) }}</th>
                                                    <th class="text-right"></th>
                                                    <th class="text-right"></th>
                                                    <!--{{ number_format($totalUp, 2) }}-->
                                                    <th class="text-right"></th>
                                                    <!--{{ $subtotal }}-->
                                                </tr>
                                                @if ($invoice->discount)
                                                    <tr>
                                                        <td colspan="2"></td>
                                                        <th class="text-right"></th>
                                                        <th class="text-right"></th>
                                                        <th style="text-align:right;">Discount ( - ):</th>
                                                        <td style="text-align:right">
                                                            <b>{{ number_format($invoice->discount, 2) ?? 0 }}</b>
                                                        </td>
                                                    </tr>
                                                @endif
                                                @if ($invoice->carrying_cost)
                                                    <tr>
                                                        <td colspan="2"></td>
                                                        <th class="text-right"></th>
                                                        <th class="text-right"></th>
                                                        <th style="text-align:right;">Carrying Cost ( + ):</th>
                                                        <td style="text-align:right">
                                                            <b>{{ number_format($invoice->carrying_cost, 2) ?? 0 }}</b>
                                                        </td>
                                                    </tr>
                                                @endif
                                                @if ($invoice->labor_bill)
                                                    <tr>
                                                        <td colspan="2"></td>
                                                        <th class="text-right"></th>
                                                        <th class="text-right"></th>
                                                        <th style="text-align:right;">Labor bill ( + ):</th>
                                                        <td style="text-align:right">
                                                            <b>{{ number_format($invoice->labor_bill, 2) ?? 0 }}</b>
                                                        </td>
                                                    </tr>
                                                @endif
                                                <tr>
                                                    <td colspan="2"></td>
                                                    <th class="text-right"></th>
                                                    <th class="text-right"></th>
                                                    <th style="text-align:right;">Total Payable Amount:</th>
                                                    <td style="text-align:right">
                                                        <b>{{ number_format($invoice->net_total, 2) ?? 0 }}</b>
                                                    </td>
                                                </tr>
                                                <tr>


                                                    <th colspan="6">
                                                        <b>In Words :</b>
                                                        {{ numberToWords((int) str_replace(',', '', $invoice->net_total)) }}
                                                    </th>

                                                </tr>
                                                {{-- <tr>
                                                    <td colspan="6"><b>Note :</b> {{ $invoice->narration ?? 'N/A' }}</td>
                                                </tr> --}}
                                            </tfoot>
                                        </table>
                                    </section>
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <section class="attachments px-3">
                                        <h3>Attachments:</h3>
                                        <ul>
                                            <li>Purchase Order</li>
                                            <li>Received Challan</li>
                                            <li>Beneficiary's Bank Information as Following:
                                                {{ $companyInfo->company_name }}</li>
                                        </ul>
                                    </section>
                                </td>
                            </tr>
                            <tr>
                                <td>

                                    <div class="row table-borderless prepared-received-section no-page-break">
                                        <div class="col-md-6 prepared-by">
                                            <h3>Prepared By:</h3>
                                            <table class="custom-table"
                                                style="width: 100%; border-collapse: collapse; border: none;">
                                                <tr>
                                                    <td><strong>Name</strong></td>
                                                    <td>:</td>
                                                    <td>{{ $invoice->user->name ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Mobile</strong></td>
                                                    <td>:</td>
                                                    <td>{{ $invoice->user->phone ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Mail</strong></td>
                                                    <td>:</td>
                                                    <td>{{ $invoice->user->email ?? 'N/A' }}</td>
                                                </tr>
                                            </table>
                                        </div>

                                        <div class="col-md-6 received-by">
                                            <h3>Received By:</h3>
                                            <p class="signature-line"></p>
                                        </div>
                                    </div>

                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pad footer (fixed to the bottom of every printed page) -->
                <footer class="pad-footer">
                    <div class="pad-footer-sheet">
                        @php
                            // line breaks of the Operational Headquarter address (as on the old print)
                            $hqAddress = str_replace(
                                ['House #1248', 'Avenue #02, Road', 'Dhaka-1216'],
                                ['House<br>#1248', 'Avenue #02,<br>Road', 'Dhaka-<br>1216'],
                                e($companyInfo->address),
                            );
                        @endphp
                        <div class="pad-footer-grid">
                            <div class="pf-center">
                                <b>Operational Headquarter:</b> {!! $hqAddress !!}
                                <b>Cell:</b><br>{{ $companyInfo->phone }}
                            </div>
                            <div class="pf-center">
                                <b>Factory Address:</b> Plot - 83/84,<br>Nagori Bazar, Kaliganj, Gazipur -<br>1720
                            </div>
                            <div class="pf-start">
                                Website: <br>
                                <a href="{{ $companyInfo->website }}">{{ $companyInfo->website }}</a><br>
                                Email: {{ $companyInfo->email }}
                            </div>
                        </div>
                    </div>
                </footer>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        function printInvoice() {
            // Hide non-print elements
            const noPrintElements = document.querySelectorAll('.no-print');
            noPrintElements.forEach(element => {
                element.style.display = 'none';
            });

            // Trigger print
            window.print();

            // Restore hidden elements after print
            setTimeout(() => {
                noPrintElements.forEach(element => {
                    element.style.display = '';
                });
            }, 100);
        }

        // Alternative print function that isolates the invoice content
        function printInvoiceIsolated() {
            const printWindow = window.open('', '_blank');
            const invoiceContent = document.querySelector('.invoice-container').outerHTML;
            const styles = document.querySelector('style').outerHTML;

            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Invoice Print</title>
                    ${styles}
                </head>
                <body>
                    ${invoiceContent}
                </body>
                </html>
            `);

            printWindow.document.close();
            printWindow.focus();

            setTimeout(() => {
                printWindow.print();
                printWindow.close();
            }, 250);
        }
    </script>
@endsection
