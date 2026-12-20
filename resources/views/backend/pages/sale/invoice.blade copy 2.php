@extends('backend.layouts.master')
@section('title')
    Sale - {{ $title }}
@endsection

@section('styles')
    <style>
        .invoice-container {
            position: relative;
            width: 100%;
            max-width: 1080px;
            margin: 0 auto 24px;
            background: #fff;
            padding: 28px 32px;
            border: 1px solid #ddd;
            box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
            color: #111827;
            font-size: 16px;
            line-height: 1.5;
            box-sizing: border-box
        }

        .invoice-container *,
        .invoice-container *::before,
        .invoice-container *::after {
            box-sizing: border-box
        }

        .invoice-container .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: .08;
            z-index: 0;
            width: min(560px, 75%);
            pointer-events: none
        }

        .invoice-container .watermark img {
            width: 100%;
            height: auto;
            display: block
        }

        .invoice-container .print-shell,
        .invoice-container .print-shell-body,
        .invoice-container .print-shell-body>tr,
        .invoice-container .print-shell-body>tr>td {
            display: block;
            width: 100%;
            padding: 0;
            margin: 0;
            border: none
        }

        .invoice-container .print-shell-head,
        .invoice-container .print-shell-foot {
            display: none
        }

        .invoice-container .invoice-content {
            position: relative;
            z-index: 1
        }

        .invoice-container .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            background: #fff;
            border-bottom: 2px solid #000;
            padding: 6px 0 14px;
            margin-bottom: 16px
        }

        .invoice-container .header-left {
            flex: 0 0 auto;
            max-width: 34%
        }

        .invoice-container .header-left img {
            max-width: 210px;
            width: 100%;
            height: auto;
            display: block
        }

        .invoice-container .header-right {
            flex: 1;
            text-align: right;
            min-width: 0
        }

        .invoice-container .header-right h1 {
            font-size: clamp(22px, 2.6vw, 32px);
            font-weight: 700;
            color: #000;
            margin: 0;
            line-height: 1.2
        }

        .invoice-container .header-right p {
            font-size: clamp(14px, 1.5vw, 17px);
            font-weight: 600;
            color: #420297;
            margin: 4px 0 0
        }

        .invoice-container .invoice-badge-wrap {
            text-align: center;
            margin: 12px 0 18px
        }

        .invoice-container .invoice-button {
            display: inline-block;
            min-width: 180px;
            padding: 6px 28px;
            background: #0f752c;
            color: #fff;
            font-size: 24px;
            font-weight: 700;
            text-align: center;
            letter-spacing: .8px;
            border-radius: 5px
        }

        .invoice-container .invoice-details {
            margin-bottom: 18px
        }

        .invoice-container .invoice-meta-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0
        }

        .invoice-container .invoice-meta-table td {
            border: none !important;
            padding: 4px 6px 4px 0;
            font-size: 18px;
            vertical-align: top
        }

        .invoice-container .meta-label {
            width: 130px;
            white-space: nowrap;
            font-weight: 700
        }

        .invoice-container .meta-colon {
            width: 16px;
            text-align: center;
            font-weight: 700
        }

        .invoice-container .supplier-customer {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            margin-bottom: 20px
        }

        .invoice-container .supplier,
        .invoice-container .customer {
            flex: 1;
            min-width: 0
        }

        .invoice-container .supplier {
            border-right: 1px solid #333;
            padding-right: 20px
        }

        .invoice-container .supplier h5,
        .invoice-container .customer h5 {
            font-size: 21px;
            font-weight: 600;
            margin: 0 0 8px
        }

        .invoice-container .supplier p,
        .invoice-container .customer p {
            font-size: 17px;
            margin: 0 0 6px;
            line-height: 1.45;
            word-break: break-word
        }

        .invoice-container .product-table {
            margin-bottom: 20px
        }

        .invoice-container .table-responsive-invoice {
            width: 100%;
            overflow-x: auto
        }

        .invoice-container .invoice-product-table {
            width: 100%;
            min-width: 640px;
            table-layout: fixed;
            border-collapse: collapse;
            border: 1px solid #000;
            margin-top: 4px
        }

        .invoice-container .invoice-product-table th,
        .invoice-container .invoice-product-table td {
            border: 1px solid #000 !important;
            padding: 9px 10px;
            font-size: 19px;
            vertical-align: middle;
            text-align: left;
            overflow-wrap: break-word
        }

        .invoice-container .invoice-product-table thead th {
            background: #f4f4f4;
            font-weight: 700
        }

        .invoice-container .product-totals th,
        .invoice-container .product-totals td {
            background: #fafafa
        }

        .invoice-container .attachments {
            margin-bottom: 20px
        }

        .invoice-container .attachments h3 {
            font-size: 19px;
            font-weight: 600;
            margin: 0 0 8px
        }

        .invoice-container .attachments ul {
            list-style: disc;
            padding-left: 22px;
            margin: 0
        }

        .invoice-container .attachments li {
            font-size: 17px;
            margin-bottom: 4px
        }

        .invoice-container .prepared-received-section {
            display: flex;
            justify-content: space-between;
            gap: 24px;
            padding: 16px 0 8px;
            margin-top: 16px
        }

        .invoice-container .prepared-by {
            flex: 0 0 38%
        }

        .invoice-container .received-by {
            flex: 0 0 38%;
            margin-right: 12%
        }

        .invoice-container .prepared-by,
        .invoice-container .received-by {
            flex: 1;
            min-width: 0
        }

        .invoice-container .received-by {
            text-align: center
        }

        .invoice-container .prepared-by h3,
        .invoice-container .received-by h3 {
            font-size: 17px;
            font-weight: 600;
            color: #333;
            margin: 0 0 10px;
            text-decoration: underline
        }

        .invoice-container .custom-table {
            width: 100%;
            border-collapse: collapse
        }

        .invoice-container .custom-table td {
            border: none !important;
            padding: 3px 6px 3px 0;
            font-size: 16px;
            vertical-align: top
        }

        .invoice-container .custom-table td:first-child {
            font-weight: 700;
            width: 78px;
            white-space: nowrap
        }

        .invoice-container .custom-table td:nth-child(2) {
            width: 12px;
            text-align: center
        }

        .invoice-container .sig-area {
            height: 54px;
            width: 195px;
            margin-bottom: 8px
        }

        .invoice-container .sig-area-right {
            margin-left: auto;
            margin-right: auto
        }

        .invoice-container .custom-footer {
            margin-top: 24px;
            padding: 16px 0 4px;
            border-top: 3px solid #007bff;
            background: #fff;
            position: relative;
            z-index: 1
        }

        .invoice-container .footer-container {
            display: flex;
            justify-content: space-between;
            gap: 24px
        }

        .invoice-container .footer-section {
            flex: 1;
            min-width: 0;
            text-align: left
        }

        .invoice-container .footer-section:last-child {
            flex: 0 0 240px
        }

        .invoice-container .footer-section p {
            font-size: 14.5px;
            margin: 0 0 4px;
            line-height: 1.45;
            word-break: break-word
        }

        .invoice-container .footer-section a {
            color: #007bff;
            text-decoration: none;
            font-weight: 700;
            word-break: break-all
        }

        @media(max-width:767.98px) {
            .invoice-container {
                padding: 14px;
                font-size: 15px
            }

            .invoice-container .header {
                flex-direction: column;
                text-align: center;
                gap: 10px
            }

            .invoice-container .header-left {
                max-width: 180px
            }

            .invoice-container .header-right {
                width: 100%;
                text-align: center
            }

            .invoice-container .header-right h1 {
                font-size: 21px
            }

            .invoice-container .invoice-button {
                font-size: 19px;
                min-width: 150px
            }

            .invoice-container .invoice-meta-table td {
                font-size: 15px
            }

            .invoice-container .supplier-customer {
                flex-direction: column;
                gap: 14px
            }

            .invoice-container .supplier {
                border-right: none;
                border-bottom: 1px solid #ddd;
                padding-right: 0;
                padding-bottom: 12px
            }

            .invoice-container .prepared-received-section {
                flex-direction: column;
                gap: 18px
            }

            .invoice-container .received-by {
                text-align: left;
                width: 100%
            }

            .invoice-container .sig-area-right {
                margin-left: 0;
                margin-right: 0
            }

            .invoice-container .footer-container {
                flex-direction: column;
                gap: 12px
            }

            .invoice-container .footer-section,
            .invoice-container .footer-section:last-child {
                flex: 1;
                width: 100%
            }
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important
            }

            @page {
                size: A4 portrait;
                margin: 6mm 8mm
            }

            html,
            body {
                width: 100% !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                background: #fff !important;
                font-size: 15px !important;
                overflow: visible !important
            }

            .no-print,
            .content-header,
            .main-header,
            .main-sidebar,
            .main-footer,
            .control-sidebar,
            .btn,
            .card-header,
            .card {
                display: none !important
            }

            .wrapper,
            .content-wrapper,
            section.content,
            .container-fluid,
            .row,
            .col-md-12 {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: 0 !important;
                background: #fff !important;
                overflow: visible !important;
                transform: none !important
            }

            .invoice-container {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                min-height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
                font-size: 15px !important;
                overflow: visible !important
            }

            .invoice-container .watermark {
                display: block !important;
                position: fixed !important;
                top: 50% !important;
                left: 50% !important;
                transform: translate(-50%, -50%) !important;
                width: 420px !important;
                opacity: .05 !important;
                z-index: 0 !important
            }

            .invoice-container .header {
                position: fixed !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                height: 80px !important;
                margin: 0 !important;
                padding: 4px 0 8px !important;
                background: #fff !important;
                border-bottom: 2px solid #000 !important;
                z-index: 20 !important;
                flex-direction: row !important;
                align-items: center !important
            }

            .invoice-container .header-left {
                max-width: 30% !important
            }

            .invoice-container .header-left img {
                max-width: 165px !important;
                max-height: 64px !important;
                object-fit: contain !important
            }

            .invoice-container .header-right {
                text-align: right !important
            }

            .invoice-container .header-right h1 {
                font-size: 26px !important;
                text-align: right !important
            }

            .invoice-container .header-right p {
                font-size: 15px !important;
                text-align: right !important
            }

            .invoice-container .custom-footer {
                position: fixed !important;
                bottom: 0 !important;
                left: 0 !important;
                right: 0 !important;
                height: 76px !important;
                margin: 0 !important;
                padding: 8px 0 0 !important;
                background: #fff !important;
                border-top: 2px solid #000 !important;
                z-index: 20 !important
            }

            .invoice-container .footer-container {
                display: flex !important;
                flex-direction: row !important;
                justify-content: space-between !important;
                gap: 16px !important
            }

            .invoice-container .footer-section {
                flex: 1.4 1 0 !important;
                text-align: left !important
            }

            .invoice-container .footer-section:nth-child(2) {
                flex: 1.1 1 0 !important
            }

            .invoice-container .footer-section:last-child {
                flex: .9 1 0 !important
            }

            .invoice-container .footer-section p {
                font-size: 13px !important;
                line-height: 1.35 !important;
                margin: 0 0 2px !important
            }

            .invoice-container .print-shell {
                display: table !important;
                width: 100% !important;
                border-collapse: collapse !important;
                border: none !important;
                margin: 0 !important;
                position: relative !important;
                z-index: 1 !important
            }

            .invoice-container .print-shell-head {
                display: table-header-group !important
            }

            .invoice-container .print-shell-foot {
                display: table-footer-group !important
            }

            .invoice-container .print-shell-body {
                display: table-row-group !important
            }

            .invoice-container .print-shell-body>tr {
                display: table-row !important;
                page-break-inside: auto !important
            }

            .invoice-container .print-shell-body>tr>td {
                display: table-cell !important;
                padding: 0 2px !important;
                border: none !important;
                vertical-align: top !important
            }

            .invoice-container .print-header-space {
                height: 92px !important
            }

            .invoice-container .print-footer-space {
                height: 88px !important
            }

            .invoice-container .invoice-badge-wrap {
                margin: 4px 0 10px !important
            }

            .invoice-container .invoice-button {
                font-size: 21px !important;
                min-width: 160px !important;
                padding: 5px 24px !important
            }

            .invoice-container .invoice-details {
                margin-bottom: 10px !important;
                page-break-inside: avoid !important
            }

            .invoice-container .invoice-meta-table td {
                font-size: 18px !important;
                padding: 2.5px 6px 2.5px 0 !important;
                line-height: 1.35 !important
            }

            .invoice-container .meta-label {
                width: 122px !important
            }

            .invoice-container .supplier-customer {
                display: flex !important;
                flex-direction: row !important;
                gap: 18px !important;
                margin-bottom: 12px !important;
                page-break-inside: avoid !important
            }

            .invoice-container .supplier {
                border-right: 1px solid #333 !important;
                border-bottom: none !important;
                padding-right: 14px !important;
                padding-bottom: 0 !important
            }

            .invoice-container .supplier h5,
            .invoice-container .customer h5 {
                font-size: 20px !important;
                margin-bottom: 5px !important
            }

            .invoice-container .supplier p,
            .invoice-container .customer p {
                font-size: 17.5px !important;
                margin-bottom: 4px !important;
                line-height: 1.4 !important
            }

            .invoice-container .product-table {
                margin-bottom: 12px !important;
                page-break-inside: auto !important
            }

            .invoice-container .table-responsive-invoice {
                overflow: visible !important;
                padding: 0 1px !important
            }

            .invoice-container .invoice-product-table {
                width: 100% !important;
                min-width: 0 !important;
                table-layout: fixed !important;
                border: 1px solid #000 !important;
                page-break-inside: auto !important
            }

            .invoice-container .invoice-product-table thead {
                display: table-header-group !important
            }

            .invoice-container .invoice-product-table tr {
                page-break-inside: avoid !important
            }

            .invoice-container .invoice-product-table th,
            .invoice-container .invoice-product-table td {
                font-size: 17.5px !important;
                padding: 8px 7px !important;
                line-height: 1.35 !important;
                border: 1px solid #000 !important;
                overflow-wrap: break-word !important
            }

            .invoice-container .invoice-closing-block {
                page-break-inside: avoid !important
            }

            .invoice-container .attachments {
                margin-bottom: 10px !important
            }

            .invoice-container .attachments h3 {
                font-size: 19px !important;
                margin-bottom: 5px !important
            }

            .invoice-container .attachments li {
                font-size: 17.5px !important;
                margin-bottom: 2px !important
            }

            .invoice-container .prepared-received-section {
                display: flex !important;
                flex-direction: row !important;
                justify-content: space-between !important;
                padding: 10px 0 4px !important;
                margin-top: 8px !important;
                border-top: none !important
            }

            .invoice-container .prepared-by {
                flex: 0 0 38% !important
            }

            .invoice-container .received-by {
                flex: 0 0 38% !important;
                margin-right: 14% !important
            }

            .invoice-container .received-by {
                text-align: center !important
            }

            .invoice-container .sig-area {
                display: block !important;
                height: 52px !important;
                width: 185px !important;
                border-bottom: none !important;
                margin-bottom: 6px !important
            }

            .invoice-container .sig-area-right {
                margin-left: auto !important;
                margin-right: auto !important
            }

            .invoice-container .prepared-by h3,
            .invoice-container .received-by h3 {
                font-size: 18.5px !important;
                margin-bottom: 6px !important
            }

            .invoice-container .custom-table td {
                font-size: 17px !important;
                padding: 2px 4px 2px 0 !important
            }
        }
    </style>
@endsection



@section('navbar-content')
    <div class="content-header no-print">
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
                            <button type="button" onclick="printInvoice()" class="btn btn-default float-right my-2">
                                <i class="fas fa-print"></i> Print
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="invoice-container">
                <!-- Watermark (fixed in print so it repeats centered on every page) -->
                <div class="watermark">
                    @if (isset($companyInfo->invoice_logo))
                        <img src="{{ asset('/backend/invoicelogo/' . $companyInfo->invoice_logo) }}" alt="">
                    @endif
                </div>

                <!-- Company Letterhead Header (fixed in print so it repeats on every page) -->
                <header class="header">
                    <div class="header-left">
                        @if (isset($companyInfo->invoice_logo))
                            <a href="{{ route('home') }}">
                                <img class="logo" src="{{ asset('/backend/invoicelogo/' . $companyInfo->invoice_logo) }}"
                                    alt="{{ $companyInfo->company_name }}">
                            </a>
                        @endif
                    </div>
                    <div class="header-right">
                        <h1>{{ $companyInfo->company_name }}</h1>
                        <p>Value Adding is Our Business</p>
                    </div>
                </header>

                <!-- Print Shell reserves top header & bottom footer space on every A4 page -->
                <table class="print-shell">
                    <thead class="print-shell-head">
                        <tr>
                            <td>
                                <div class="print-header-space"></div>
                            </td>
                        </tr>
                    </thead>
                    <tfoot class="print-shell-foot">
                        <tr>
                            <td>
                                <div class="print-footer-space"></div>
                            </td>
                        </tr>
                    </tfoot>
                    <tbody class="print-shell-body">
                        <tr>
                            <td>
                                <div class="invoice-content">
                                    <section class="invoice-details">
                                        <div class="invoice-info">
                                            <div class="invoice-badge-wrap">
                                                <div class="invoice-button">
                                                    <span>INVOICE</span>
                                                </div>
                                            </div>
                                            <table class="invoice-meta-table table-borderless">
                                                <tr>
                                                    <td class="meta-label">Date</td>
                                                    <td class="meta-colon">:</td>
                                                    <td class="meta-value">{{ $invoice->date }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="meta-label">Invoice No</td>
                                                    <td class="meta-colon">:</td>
                                                    <td class="meta-value">{{ $invoice->invoice_no ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="meta-label">Challan No</td>
                                                    <td class="meta-colon">:</td>
                                                    <td class="meta-value">
                                                        {{ str_replace('SV', 'CN', $invoice->invoice_no ?? 'N/A') }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="meta-label">PO No</td>
                                                    <td class="meta-colon">:</td>
                                                    <td class="meta-value">{{ $invoice->po_invoice }}</td>
                                                </tr>
                                                <tr>
                                                    <td class="meta-label">PO Date</td>
                                                    <td class="meta-colon">:</td>
                                                    <td class="meta-value">{{ $invoice->po_date }}</td>
                                                </tr>
                                            </table>
                                        </div>
                                    </section>

                                    <section class="supplier-customer">
                                        <div class="supplier">
                                            <h5>Supplied By:</h5>
                                            <p><strong>{{ $companyInfo->company_name }}</strong></p>
                                            <p><strong>Office Address:</strong> {{ $companyInfo->address }}</p>
                                            <p><strong>Factory &amp; Warehouse:</strong>
                                                {{ $invoice->branch->address ?? '' }}</p>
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

                                    <section class="product-table">
                                        <div class="table-responsive-invoice">
                                            <table class="invoice-product-table">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 8%; text-align: center;">SN</th>
                                                        <th style="width: 40%;">Product Name</th>
                                                        <th style="width: 12%; text-align: center;">Quantity</th>
                                                        <th style="width: 7%; text-align: center;">Vat</th>
                                                        <th style="width: 16%; text-align: right;">Unit Price (Tk)</th>
                                                        <th style="width: 17%; text-align: right;">Total Price (Tk)</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="product-rows">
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
                                                            <td class="text-center">{{ $loop->iteration }}</td>
                                                            <td>{{ $detail->product->name ?? 'N/A' }}</td>
                                                            <td class="text-center">{{ $detail->qty ?? 'N/A' }}
                                                                {{ optional(optional(optional($detail)->product)->unit)->name ?? 'N/A' }}
                                                            </td>
                                                            <td class="text-center">{{ $detail->vat ?? '0' }}</td>
                                                            <td class="text-right">
                                                                {{ number_format($detail->rate, 2) ?? '0' }}</td>
                                                            <td class="text-right">
                                                                {{ number_format($detail->price, 2) ?? 'N/A' }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                                <tbody class="product-totals">
                                                    <tr>
                                                        <th colspan="1" style="text-align: center">TOTAL</th>
                                                        <th class="text-right"></th>
                                                        <th class="text-center">{{ number_format($totalQty, 2) }}</th>
                                                        <th class="text-right"></th>
                                                        <th class="text-right"></th>
                                                        <!--{{ number_format($totalUp, 2) }}-->
                                                        <th class="text-right"></th>
                                                        <!--{{ $subtotal ?? '0.00' }}-->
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
                                                </tbody>
                                            </table>
                                        </div>
                                    </section>

                                    <div class="invoice-closing-block">
                                        <section class="attachments">
                                            <h3>Attachments:</h3>
                                            <ul>
                                                <li>Purchase Order</li>
                                                <li>Received Challan</li>
                                                <li>Beneficiary's Bank Information as Following:
                                                    {{ $companyInfo->company_name }}</li>
                                            </ul>
                                        </section>

                                        <div class="prepared-received-section">
                                            <div class="prepared-by">
                                                <div class="sig-area"></div>
                                                <h3>Prepared By:</h3>
                                                <table class="custom-table table-borderless">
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

                                            <div class="received-by">
                                                <div class="sig-area sig-area-right"></div>
                                                <h3>Received By:</h3>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <!-- Company Footer (fixed in print so it repeats on every page) -->
                <footer class="custom-footer">
                    <div class="footer-container">
                        <div class="footer-section">
                            <p><b>Operational Headquarter:</b> {{ $companyInfo->address }} <b>Cell:</b>
                                {{ $companyInfo->phone }}</p>
                        </div>

                        <div class="footer-section">
                            <p><b>Factory Address:</b> Plot - 83/84, Nagori Bazar, Kaliganj, Gazipur - 1720</p>
                        </div>

                        <div class="footer-section">
                            <p>Website: <br><a href="{{ $companyInfo->website }}">{{ $companyInfo->website }}</a></p>
                            <p>Email: {{ $companyInfo->email }}</p>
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
            window.print();
        }
    </script>
@endsection
