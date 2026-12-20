@extends('backend.layouts.master')
@section('title')
    {{ $title }}
@endsection

@section('styles')
    <style>
        .bootstrap-switch-large {
            width: 200px;
        }

        /* Main invoice table: fixed layout so column widths never overflow
                       the card, and long account names wrap instead of pushing the
                       table wider. */
        #datatablexcel {
            table-layout: fixed;
            width: 100%;
        }

        #datatablexcel th,
        #datatablexcel td {
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        /* Small screens: shrink the logo so the header table fits. */
        @media (max-width: 767px) {
            .invoice-header-logo img {
                width: 120px !important;
            }
        }

        /* ---------- Print: nothing breaks, nothing gets cut ---------- */
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        @media print {

            /* Hide everything that is not the invoice itself. */
            .no-print,
            .content-header,
            .main-header,
            .main-sidebar,
            .main-footer {
                display: none !important;
            }

            /* Remove card chrome so the invoice uses the full page. */
            .card {
                border: none !important;
                box-shadow: none !important;
            }

            .card-body {
                padding: 0 !important;
            }

            .content-wrapper {
                margin: 0 !important;
                padding: 0 !important;
            }

            /* .table-responsive sets overflow-x: auto — on print that clips
                           the table. Make it visible so the whole table prints. */
            .table-responsive {
                overflow: visible !important;
                display: block !important;
            }

            /* Keep the table inside the page width (portrait A4 is
                           narrow, so smaller font + tighter padding). */
            #datatablexcel {
                table-layout: fixed;
                width: 100%;
                font-size: 11px;
            }

            #datatablexcel th,
            #datatablexcel td {
                padding: 3px 4px !important;
            }

            /* Print the green thank-you bar (browsers skip backgrounds
                           by default). */
            .bg-success {
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }

            /* Avoid splitting a row across two pages. */
            tr {
                page-break-inside: avoid;
            }
        }
    </style>
@endsection
@section('navbar-content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        Voucher </h1>
                </div><!-- /.col -->
            </div><!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>
@endsection

@section('admin-content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-default">
                <div class="card-header no-print">
                    <h3 class="card-title">Credit Voucher Report</h3>
                    <a onclick="window.print()" target="_blank" class="btn btn-default float-right my-2 no-print"><i
                            class="fas fa-print"></i>
                        Print</a>
                    <div id="tableActions" class=" float-right my-2 no-print"></div>
                </div>

                <div class="card-body">

                    <div class="invoice p-3 mb-3">
                        <div class="row">
                            <div class="col-12 table-responsive">
                                <table class="table  table-bordered">
                                    <tr>
                                        <td class="invoice-header-logo" style="text-align: center">
                                            @if (isset($companyInfo->logo))
                                                <a href="{{ route('home') }}">
                                                    <img width="200px"
                                                        src="{{ asset('/backend/logo/' . $companyInfo->logo) }}"
                                                        style="" alt="">
                                                </a>
                                            @endif

                                        </td>

                                        <td width="70%" style="text-align: center">
                                            <b style="font-size : 20px">{{ $companyInfo->company_name ?? 'N/A' }}</b>
                                            <address>
                                                Phone : <strong>{{ $companyInfo->phone ?? 'N/A' }}</strong><br>
                                                Address : <strong><em>{{ $companyInfo->address ?? 'N/A' }}</em></strong><br>
                                            </address>
                                            <h4 style="margin-top: -20px">Receive Voucher</h4>
                                            <div class="row">
                                                <div class="col-md-4 text-left">No:
                                                    {{ $creditVoucher->voucher_no ?? '' }}
                                                </div>
                                                <div class="col-md-4 text-center">Status:
                                                    {{ (int) ($creditVoucher->approve ?? 0) === 1 ? 'Approved' : 'Pending' }}
                                                </div>
                                                <div class="col-md-4 text-right">Date:
                                                    {{ date('d-M-Y', strtotime($creditVoucher->date)) }}</div>
                                            </div>
                                        </td>
                                    </tr>
                                </table>
                                <table id="datatablexcel" class="table table-striped table-bordered">
                                    <?php
                                    $count = 0;
                                    ?>
                                    <thead>
                                        <tr>
                                            <td height="25" width="4%"><strong>SL.</strong></td>
                                            <td width="20%"><strong>Account</strong></td>
                                            <td width="7%"><strong>Against Bill</strong></td>
                                            <td width="7%"><strong>Bill Amount</strong></td>
                                            <td width="7%"><strong>Due After</strong></td>
                                            @if (!empty($creditVoucher->project_id))
                                                @php
                                                    $count += 1;
                                                @endphp
                                                <td width="8%"><strong>Project</strong></td>
                                            @endif
                                            @if (!empty($creditVoucher->supplier_id))
                                                @php
                                                    $count += 1;
                                                @endphp
                                                <td width="8%"><strong>Supplier</strong></td>
                                            @endif
                                            @if (!empty($creditVoucher->customer_id))
                                                @php
                                                    $count += 1;
                                                @endphp
                                                <td width="8%"><strong>Customer</strong></td>
                                            @endif
                                            @if (!empty($creditVoucher->employee_id))
                                                @php
                                                    $count += 1;
                                                @endphp
                                                <td width="8%"><strong>Employee</strong></td>
                                            @endif

                                            <td width="15%" align="right">
                                                <strong>Debit</strong>
                                            </td>
                                            <td width="15%" align="right">
                                                <strong>Credit</strong>
                                            </td>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php
                                            $totalCredit = 0;
                                            $totalDebit = 0;
                                        @endphp

                                        @if (count($details) != 0)
                                            @foreach ($details as $key => $detail)
                                                <tr class="table_data">
                                                    <td align="right">
                                                        <strong>{{ $key + 1 }}</strong>
                                                    </td>

                                                    <td align="right">
                                                        <strong>{{ $detail->account->account_name ?? ' ' }}</strong>
                                                    </td>

                                                    <td align="right">
                                                        <strong>{{ $detail->payment_invoice ?? '' }}</strong>
                                                        @if (!empty($detail->payment_invoice) && isset($billInfo[$detail->payment_invoice]))
                                                            <br><span>{{ $billInfo[$detail->payment_invoice]['status'] }}</span>
                                                        @endif
                                                    </td>
                                                    <td align="right">
                                                        <strong>{{ !empty($detail->payment_invoice) && isset($billInfo[$detail->payment_invoice]) ? number_format($billInfo[$detail->payment_invoice]['amount'], 2) : '' }}</strong>
                                                    </td>
                                                    <td align="right">
                                                        <strong>{{ !empty($detail->payment_invoice) && isset($billInfo[$detail->payment_invoice]) ? number_format($billInfo[$detail->payment_invoice]['due_after'], 2) : '' }}</strong>
                                                    </td>

                                                    @if (!empty($creditVoucher->project_id))
                                                        <td align="right">
                                                            <strong>{{ $creditVoucher->project->name ?? '' }}</strong>
                                                        </td>
                                                    @endif

                                                    @if (!empty($creditVoucher->supplier_id))
                                                        <td align="right">
                                                            <strong>{{ $creditVoucher->supplier->name ?? '' }}</strong>
                                                        </td>
                                                    @endif

                                                    @if (!empty($creditVoucher->customer_id))
                                                        <td align="right">
                                                            <strong>{{ $creditVoucher->customer->name ?? '' }}</strong>
                                                        </td>
                                                    @endif

                                                    @if (!empty($creditVoucher->employee_id))
                                                        <td align="right">
                                                            <strong>{{ $creditVoucher->employee->name ?? '' }}</strong>
                                                        </td>
                                                    @endif

                                                    <td align="right">
                                                        <?php
                                                        $totalDebit += $detail->debit == null ? 0 : $detail->debit;
                                                        ?>
                                                        <strong>
                                                            {{ number_format($detail->debit == null ? 0 : $detail->debit, 2) }}</strong>

                                                    </td>
                                                    <td align="right">
                                                        <?php
                                                        $totalCredit += $detail->credit == null ? 0 : $detail->credit;
                                                        ?>
                                                        <strong>
                                                            {{ number_format($detail->credit == null ? 0 : $detail->credit, 2) }}</strong>

                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr>
                                                <td colspan="{{ 7 + $count }}" class="text-center">No Data Found</td>
                                            </tr>
                                        @endif
                                    </tbody>
                                    <tfoot>
                                        <tr class="table_data">
                                            <td colspan="{{ 4 + $count }}"><strong>Note:
                                                    {{ $creditVoucher->note }}</strong>
                                            </td>
                                            <td align="right"><strong>Total</strong>
                                            </td>
                                            <td align="right">
                                                <strong>{{ number_format($totalDebit, 2) }}</strong>
                                            </td>
                                            <td align="right">
                                                <strong>{{ number_format($totalCredit, 2) }}</strong>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <div class="col-12 mt-3 table-responsive">
                                <table class="table table-bordered table-sm">
                                    <thead>
                                        <tr>
                                            <th>Bills in this voucher</th>
                                            <th>Bill Total</th>
                                            <th>Paid Now</th>
                                            <th>Due After</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td><strong>{{ count($billInfo) }}</strong></td>
                                            <td align="right"><strong>{{ number_format($billTotal, 2) }}</strong></td>
                                            <td align="right"><strong>{{ number_format($paidNow, 2) }}</strong></td>
                                            <td align="right"><strong>{{ number_format($dueAfterTotal, 2) }}</strong></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="col-12">
                                <table style="width: 100%; border: none; margin-top: 50px;">
                                    <tr>
                                        <td
                                            style="width: 33.33%; text-align: left; vertical-align: top; border: none; padding: 0;">
                                            <p style="margin: 0;">Prepared By:
                                                {{ $creditVoucher->createdby->name ?? '' }}<br />
                                                Date:____________________</p>
                                        </td>
                                        <td
                                            style="width: 33.33%; text-align: center; vertical-align: top; border: none; padding: 0;">
                                            <p style="margin: 0;">Received By:________________<br />
                                                Date:_________________</p>
                                        </td>
                                        <td
                                            style="width: 33.33%; text-align: right; vertical-align: top; border: none; padding: 0;">
                                            <p style="margin: 0;">Approved By:________________<br />
                                                Date:_________________</p>
                                        </td>
                                    </tr>
                                </table>
                            </div>

                            <hr>

                            <div class="col-md-12 bg-success" style="text-align: center">
                                Thank you for choosing {{ $companyInfo->company_name ?? 'N/A' }} products.
                                We believe you will be satisfied by our services.
                            </div>
                            <!-- /.col -->

                        </div>
                        <!-- Table row -->
                    </div>

                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    @include('backend.pages.reports.excel')
@endsection
