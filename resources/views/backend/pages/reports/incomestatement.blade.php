@extends('backend.layouts.master')
@section('title')
    Report - {{ $title }}
@endsection

@section('styles')
    <style>
        .is-section-title td {
            background-color: #e9ecef;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 8px 12px;
        }

        .is-subtotal td {
            background-color: #f8f9fa;
            font-weight: 600;
            border-top: 1.5px solid #dee2e6;
        }

        .is-profit td {
            background-color: #d4edda;
            font-weight: 700;
            border-top: 2px solid #28a745;
            font-size: 15px;
        }

        .is-loss td {
            background-color: #f8d7da;
            font-weight: 700;
            border-top: 2px solid #dc3545;
            font-size: 15px;
        }

        .is-operating td {
            background-color: #cce5ff;
            font-weight: 600;
            border-top: 1.5px solid #004085;
        }

        .amount-col {
            text-align: right;
            min-width: 130px;
            font-variant-numeric: tabular-nums;
        }

        .text-danger-amount {
            color: #dc3545;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            tfoot {
                display: table-row-group;
            }
        }
    </style>
@endsection

@section('navbar-content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Report</h1>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('admin-content')
    <div class="row">

        <div class="col-md-12 no-print">
            <div class="card card-outline card-info">
                <div class="card-body">
                    <form action="{{ route('report.incomestatement.incomestatement') }}" method="GET">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>From Date:</label>
                                    <input type="date" class="form-control" name="from_date" id="from_date"
                                        value="{{ $startDate ?? '' }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>To Date:</label>
                                    <input type="date" class="form-control" name="to_date" id="to_date"
                                        value="{{ $endDate ?? '' }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Branch:</label>
                                    <select name="branch_id" id="branch_id" class="form-control">
                                        <option value="all" {{ ($branch_id ?? 'all') == 'all' ? 'selected' : '' }}>All
                                            Branches</option>
                                        <option value="unassigned"
                                            {{ ($branch_id ?? 'all') == 'unassigned' ? 'selected' : '' }}>Unassigned (No
                                            Branch)</option>

                                        @foreach ($branches ?? [] as $branch)
                                            <option value="{{ $branch->id }}"
                                                {{ (string) ($branch_id ?? 'all') === (string) $branch->id ? 'selected' : '' }}>
                                                {{ $branch->branchCode }} - {{ $branch->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>&nbsp;</label><br>
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="fa fa-search"></i> Search
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="card card-default">
                <div class="card-header no-print">
                    <h3 class="card-title">Income Statement Report</h3>
                    <a onclick="window.print()" class="btn btn-default float-right my-2">
                        <i class="fas fa-print"></i> Print
                    </a>
                </div>

                <div class="card-body">
                    <div class="invoice p-3 mb-3">

                        <div class="row mb-3">
                            <div class="col-12 text-center">
                                @if (isset($companyInfo->logo))
                                    <img width="100px" src="{{ asset('/backend/logo/' . $companyInfo->logo) }}"
                                        alt="Logo"><br>
                                @endif
                                <h4><strong>{{ $companyInfo->company_name ?? '' }}</strong></h4>
                                <h5>Income Statement (Profit &amp; Loss)</h5>
                                <p>From: <strong>{{ $startDate }}</strong> &nbsp;|&nbsp; To:
                                    <strong>{{ $endDate }}</strong>
                                </p>
                                <p>Branch: <strong>{{ $selectedBranchName ?? 'All Branches' }}</strong></p>
                                <p class="text-muted"><small>ভাউচার তারিখ (voucher_date) অনুযায়ী &nbsp;|&nbsp; আগের
                                        পিরিয়ড: {{ $prevStartDate ?? '' }} থেকে {{ $prevEndDate ?? '' }}</small></p>

                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead>
                                    <tr style="background:#343a40; color:#fff;">
                                        <th>Particulars</th>
                                        <th class="amount-col">Amount (৳)</th>
                                        <th class="amount-col">Previous Period (৳)</th>
                                        <th class="amount-col">Change %</th>
                                        <th class="text-center no-print" style="width:100px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>

                                    <tr class="is-section-title">
                                        <td colspan="5">Income</td>
                                    </tr>
                                    @foreach ($revenueLines ?? [] as $line)
                                        <tr>
                                            <td class="pl-4">{{ $line['account_name'] }}</td>
                                            <td class="amount-col">
                                                {{ $line['amount'] < 0 ? '(' . number_format(abs($line['amount']), 2) . ')' : number_format($line['amount'], 2) }}
                                            </td>
                                            <td class="amount-col">-</td>
                                            <td class="amount-col">-</td>
                                            <td class="text-center no-print">
                                                <button type="button" class="btn btn-sm btn-outline-info details-btn"
                                                    data-category="revenue" data-account-id="{{ $line['account_id'] }}">
                                                    <i class="fa fa-eye"></i> Details
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr class="is-subtotal">
                                        <td>Total Income (A)</td>
                                        <td class="amount-col">{{ number_format($totalRevenue, 2) }}</td>
                                        <td class="amount-col">{{ number_format($prevTotalRevenue ?? 0, 2) }}</td>
                                        <td class="amount-col {{ ($changeRevenue ?? 0) < 0 ? 'text-danger-amount' : '' }}">
                                            {{ is_null($changeRevenue ?? null) ? '-' : number_format($changeRevenue, 1) . '%' }}
                                        </td>
                                        <td class="text-center no-print">
                                            <button type="button" class="btn btn-sm btn-info details-btn"
                                                data-category="revenue">
                                                <i class="fa fa-eye"></i> Details
                                            </button>
                                        </td>
                                    </tr>

                                    <tr class="is-section-title">
                                        <td colspan="5">Cost of Goods Sold (COGS)</td>
                                    </tr>
                                    <tr>
                                        <td class="pl-4">Opening Stock</td>
                                        <td class="amount-col">{{ number_format($openingStock ?? 0, 2) }}</td>
                                        <td class="amount-col">-</td>
                                        <td class="amount-col">-</td>
                                        <td class="text-center no-print">
                                            <button type="button" class="btn btn-sm btn-outline-info details-btn"
                                                data-category="stock"
                                                data-as-of="{{ \Carbon\Carbon::parse($startDate)->subDay()->toDateString() }}">
                                                <i class="fa fa-eye"></i> Details
                                            </button>
                                        </td>
                                    </tr>
                                    @foreach ($purchaseLines ?? [] as $line)
                                        <tr>
                                            <td class="pl-4">{{ $line['account_name'] }}</td>
                                            <td class="amount-col">
                                                {{ $line['amount'] < 0 ? '(' . number_format(abs($line['amount']), 2) . ')' : number_format($line['amount'], 2) }}
                                            </td>
                                            <td class="amount-col">-</td>
                                            <td class="amount-col">-</td>
                                            <td class="text-center no-print">
                                                <button type="button" class="btn btn-sm btn-outline-info details-btn"
                                                    data-category="cogs" data-account-id="{{ $line['account_id'] }}">
                                                    <i class="fa fa-eye"></i> Details
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                    @foreach ($purchaseReturnLines ?? [] as $line)
                                        <tr>
                                            <td class="pl-4">Less: {{ $line['account_name'] }}</td>
                                            <td class="amount-col">({{ number_format(abs($line['amount']), 2) }})</td>
                                            <td class="amount-col">-</td>
                                            <td class="amount-col">-</td>
                                            <td class="text-center no-print">
                                                <button type="button" class="btn btn-sm btn-outline-info details-btn"
                                                    data-category="cogs" data-account-id="{{ $line['account_id'] }}">
                                                    <i class="fa fa-eye"></i> Details
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr>
                                        <td class="pl-4">Less: Closing Stock</td>
                                        <td class="amount-col">({{ number_format($closingStock ?? 0, 2) }})</td>
                                        <td class="amount-col">-</td>
                                        <td class="amount-col">-</td>
                                        <td class="text-center no-print">
                                            <button type="button" class="btn btn-sm btn-outline-info details-btn"
                                                data-category="stock" data-as-of="{{ $endDate }}">
                                                <i class="fa fa-eye"></i> Details
                                            </button>
                                        </td>
                                    </tr>
                                    <tr class="is-subtotal">
                                        <td>Total COGS (B) = Opening + Purchase &minus; Purchase Return &minus; Closing</td>
                                        <td class="amount-col">{{ number_format($totalCOGS, 2) }}</td>
                                        <td class="amount-col">{{ number_format($prevTotalCOGS ?? 0, 2) }}</td>
                                        <td class="amount-col {{ ($changeCogs ?? 0) < 0 ? 'text-danger-amount' : '' }}">
                                            {{ is_null($changeCogs ?? null) ? '-' : number_format($changeCogs, 1) . '%' }}
                                        </td>
                                        <td class="text-center no-print">
                                            <button type="button" class="btn btn-sm btn-info details-btn"
                                                data-category="cogs">
                                                <i class="fa fa-eye"></i> Details
                                            </button>
                                        </td>
                                    </tr>

                                    <tr class="{{ $grossProfit >= 0 ? 'is-profit' : 'is-loss' }}">
                                        <td>Gross Profit (A &minus; B)
                                            @if (!is_null($grossMarginPct ?? null))
                                                <small>— {{ number_format($grossMarginPct, 1) }}% margin</small>
                                            @endif
                                        </td>
                                        <td class="amount-col {{ $grossProfit < 0 ? 'text-danger-amount' : '' }}">
                                            {{ number_format($grossProfit, 2) }}
                                        </td>
                                        <td class="amount-col">{{ number_format($prevGrossProfit ?? 0, 2) }}</td>
                                        <td class="amount-col {{ ($changeGross ?? 0) < 0 ? 'text-danger-amount' : '' }}">
                                            {{ is_null($changeGross ?? null) ? '-' : number_format($changeGross, 1) . '%' }}
                                        </td>
                                        <td class="no-print"></td>
                                    </tr>

                                    <tr class="is-section-title">
                                        <td colspan="5">Direct Expenses</td>
                                    </tr>
                                    @foreach ($directExpenseLines ?? [] as $line)
                                        <tr>
                                            <td class="pl-4">{{ $line['account_name'] }}</td>
                                            <td class="amount-col">
                                                {{ $line['amount'] < 0 ? '(' . number_format(abs($line['amount']), 2) . ')' : number_format($line['amount'], 2) }}
                                            </td>
                                            <td class="amount-col">-</td>
                                            <td class="amount-col">-</td>
                                            <td class="text-center no-print">
                                                <button type="button" class="btn btn-sm btn-outline-info details-btn"
                                                    data-category="cogs" data-account-id="{{ $line['account_id'] }}">
                                                    <i class="fa fa-eye"></i> Details
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr class="is-subtotal">
                                        <td>Total Direct Expenses (C)</td>
                                        <td class="amount-col">{{ number_format($totalDirectExpenses ?? 0, 2) }}</td>
                                        <td class="amount-col">{{ number_format($prevDirectExp ?? 0, 2) }}</td>
                                        <td class="amount-col">-</td>
                                        <td class="no-print"></td>
                                    </tr>

                                    <tr class="is-section-title">
                                        <td colspan="5">Operating Expenses</td>
                                    </tr>
                                    @foreach ($opexLines ?? [] as $line)
                                        <tr>
                                            <td class="pl-4">{{ $line['account_name'] }}</td>
                                            <td class="amount-col">
                                                {{ $line['amount'] < 0 ? '(' . number_format(abs($line['amount']), 2) . ')' : number_format($line['amount'], 2) }}
                                            </td>
                                            <td class="amount-col">-</td>
                                            <td class="amount-col">-</td>
                                            <td class="text-center no-print">
                                                <button type="button" class="btn btn-sm btn-outline-info details-btn"
                                                    data-category="opex" data-account-id="{{ $line['account_id'] }}">
                                                    <i class="fa fa-eye"></i> Details
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr class="is-subtotal">
                                        <td>Total Operating Expenses (D)</td>
                                        <td class="amount-col">{{ number_format($totalOpex, 2) }}</td>
                                        <td class="amount-col">{{ number_format($prevTotalOpex ?? 0, 2) }}</td>
                                        <td class="amount-col {{ ($changeOpex ?? 0) < 0 ? 'text-danger-amount' : '' }}">
                                            {{ is_null($changeOpex ?? null) ? '-' : number_format($changeOpex, 1) . '%' }}
                                        </td>
                                        <td class="text-center no-print">
                                            <button type="button" class="btn btn-sm btn-info details-btn"
                                                data-category="opex">
                                                <i class="fa fa-eye"></i> Details
                                            </button>
                                        </td>
                                    </tr>

                                    <tr class="is-operating">
                                        <td>Operating Income (A &minus; B &minus; C &minus; D)</td>
                                        <td class="amount-col {{ $operatingIncome < 0 ? 'text-danger-amount' : '' }}">
                                            {{ number_format($operatingIncome, 2) }}
                                        </td>
                                        <td class="amount-col">{{ number_format($prevOperatingIncome ?? 0, 2) }}</td>
                                        <td
                                            class="amount-col {{ ($changeOperating ?? 0) < 0 ? 'text-danger-amount' : '' }}">
                                            {{ is_null($changeOperating ?? null) ? '-' : number_format($changeOperating, 1) . '%' }}
                                        </td>
                                        <td class="no-print"></td>
                                    </tr>

                                    <tr class="is-section-title">
                                        <td colspan="5">Non-Operating Income</td>
                                    </tr>
                                    @foreach ($nonOpLines ?? [] as $line)
                                        <tr>
                                            <td class="pl-4">{{ $line['account_name'] }}</td>
                                            <td class="amount-col">
                                                {{ $line['amount'] < 0 ? '(' . number_format(abs($line['amount']), 2) . ')' : number_format($line['amount'], 2) }}
                                            </td>
                                            <td class="amount-col">-</td>
                                            <td class="amount-col">-</td>
                                            <td class="text-center no-print">
                                                <button type="button" class="btn btn-sm btn-outline-info details-btn"
                                                    data-category="nonop" data-account-id="{{ $line['account_id'] }}">
                                                    <i class="fa fa-eye"></i> Details
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr class="is-subtotal">
                                        <td>Total Non-Operating Income (E)</td>
                                        <td class="amount-col">{{ number_format($totalNonOpIncome, 2) }}</td>
                                        <td class="amount-col">{{ number_format($prevTotalNonOpIncome ?? 0, 2) }}</td>
                                        <td class="amount-col {{ ($changeNonOp ?? 0) < 0 ? 'text-danger-amount' : '' }}">
                                            {{ is_null($changeNonOp ?? null) ? '-' : number_format($changeNonOp, 1) . '%' }}
                                        </td>
                                        <td class="text-center no-print">
                                            <button type="button" class="btn btn-sm btn-info details-btn"
                                                data-category="nonop">
                                                <i class="fa fa-eye"></i> Details
                                            </button>
                                        </td>
                                    </tr>

                                    <tr class="{{ $netIncome >= 0 ? 'is-profit' : 'is-loss' }}">
                                        <td>
                                            Net {{ $netIncome >= 0 ? 'Profit' : 'Loss' }} (A &minus; B &minus; C &minus; D
                                            + E)
                                            @if ($netIncome >= 0)
                                                <span class="badge badge-success">Profitable</span>
                                            @else
                                                <span class="badge badge-danger">Loss</span>
                                            @endif
                                        </td>
                                        <td class="amount-col {{ $netIncome < 0 ? 'text-danger-amount' : '' }}">
                                            {{ number_format($netIncome, 2) }}
                                        </td>
                                        <td class="amount-col">{{ number_format($prevNetIncome ?? 0, 2) }}</td>
                                        <td class="amount-col {{ ($changeNet ?? 0) < 0 ? 'text-danger-amount' : '' }}">
                                            {{ is_null($changeNet ?? null) ? '-' : number_format($changeNet, 1) . '%' }}
                                        </td>
                                        <td class="no-print"></td>
                                    </tr>

                                </tbody>
                            </table>
                        </div>

                        <div class="row mt-3">
                            <div class="col-md-12">
                                @if ($tieOutOk ?? false)
                                    <div class="alert alert-success py-2 mb-0">
                                        <strong>Trial Balance মিল-চেক ✓ মিলেছে:</strong>
                                        Net Profit {{ number_format($netIncome, 2) }} = TB লাভ
                                        {{ number_format($tbNetIncome ?? 0, 2) }} &minus; Opening Stock
                                        {{ number_format($openingStock ?? 0, 2) }} + Closing Stock
                                        {{ number_format($closingStock ?? 0, 2) }} (পার্থক্য 0.00)
                                    </div>
                                @else
                                    <div class="alert alert-danger py-2 mb-0">
                                        <strong>Trial Balance মিল-চেক ✗ মিলেনি:</strong>
                                        পার্থক্য {{ number_format($tieOutDiff ?? 0, 2) }} —
                                        Net Profit {{ number_format($netIncome, 2) }}, TB লাভ
                                        {{ number_format($tbNetIncome ?? 0, 2) }} (Opening
                                        {{ number_format($openingStock ?? 0, 2) }}, Closing
                                        {{ number_format($closingStock ?? 0, 2) }})
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="row mt-5">
                            <div class="col-md-4">
                                <p>Prepared By: _____________<br>Date: ____________________</p>
                            </div>
                            <div class="col-md-4"></div>
                            <div class="col-md-4 text-right">
                                <p>Approved By: ________________<br>Date: _________________</p>
                            </div>
                        </div>

                        <hr>
                        <div class="col-md-12 bg-success text-center py-2">
                            Thank you for choosing {{ $companyInfo->company_name ?? 'N/A' }} products.
                        </div>

                    </div>
                </div>
            </div>
        </div>

    </div>

    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailsModalTitle">Transaction Details</h5>
                    <button type="button" class="btn btn-default btn-sm no-print" onclick="printModal()">
                        <i class="fa fa-print"></i> Print
                    </button>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" id="detailsModalBody">
                    <div class="text-center py-4">
                        <i class="fa fa-spinner fa-spin"></i> Loading...
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="groupItemsModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="groupItemsModalTitle">Voucher Details</h5>
                    <button type="button" class="btn btn-success btn-sm no-print mr-1" onclick="exportGroupToExcel()">
                        <i class="fa fa-file-excel"></i> Excel
                    </button>
                    <button type="button" class="btn btn-default btn-sm no-print" onclick="printGroupModal()">
                        <i class="fa fa-print"></i> Print
                    </button>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body" id="groupItemsModalBody"></div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            // Main summary modal open kora — category wise (revenue/cogs/opex/nonop)
            // নতুন: লাইনের Details হলে account_id যায়, স্টক লাইনে category=stock + as_of যায়
            $('.details-btn').on('click', function() {
                var category = $(this).data('category');
                var accountId = $(this).data('account-id');
                var asOf = $(this).data('as-of');
                var fromDate = $('#from_date').val();
                var toDate = $('#to_date').val();
                var branchId = $('#branch_id').val();

                var rowLabel = $(this).closest('tr').find('td:first').text().trim();

                $('#detailsModalTitle').text(rowLabel + ' — Details');
                $('#detailsModalBody').html(
                    '<div class="text-center py-4"><i class="fa fa-spinner fa-spin"></i> Loading...</div>'
                );
                $('#detailsModal').modal('show');

                $.ajax({
                    url: '{{ route('report.incomestatement.details') }}',
                    type: 'GET',
                    data: {
                        category: category,
                        account_id: accountId,
                        as_of: asOf,
                        from_date: fromDate,
                        to_date: toDate,
                        branch_id: branchId

                    },
                    success: function(response) {
                        $('#detailsModalBody').html(response);
                    },
                    error: function() {
                        $('#detailsModalBody').html(
                            '<p class="text-danger">Details loading some issue</p>');
                    }
                });
            });

            // Added: 2026-07-25 — group row e click korle 2nd modal e voucher-wise item dekhabe
            $(document).on('click', '.group-header', function() {
                var accountName = $(this).data('account');
                var items = $(this).data('items'); // jQuery auto JSON parse kore
                var debitTotal = $(this).data('debit-total');
                var creditTotal = $(this).data('credit-total');

                $('#groupItemsModalTitle').text(accountName + ' — Voucher Details');

                var rows = '';
                if (!items || items.length === 0) {
                    rows = '<tr><td colspan="5" class="text-center text-muted">NO Record Found</td></tr>';
                } else {
                    $.each(items, function(i, item) {
                        rows += '<tr>' +
                            '<td>' + item.date + '</td>' +
                            '<td>' + accountName + '</td>' +
                            '<td>' + item.voucher + '</td>' +
                            '<td class="text-right">' + item.debit + '</td>' +
                            '<td class="text-right">' + item.credit + '</td>' +
                            '</tr>';
                    });
                }

                var tableHtml = '<table class="table table-bordered table-sm" id="groupExportTable">' +
                    '<thead><tr style="background:#343a40; color:#fff;">' +
                    '<th>Date</th><th>Account Name</th><th>Voucher No</th>' +
                    '<th class="text-right">Debit</th><th class="text-right">Credit</th>' +
                    '</tr></thead>' +
                    '<tbody>' + rows + '</tbody>' +
                    '<tfoot><tr style="background:#e9ecef; font-weight:600;">' +
                    '<td colspan="3">Net Total</td>' +
                    '<td class="text-right">' + debitTotal + '</td>' +
                    '<td class="text-right">' + creditTotal + '</td>' +
                    '</tr></tfoot>' +
                    '</table>';

                $('#groupItemsModalBody').html(tableHtml);
                $('#groupItemsModal').modal('show');
            });
        });

        // Main summary modal print
        function printModal() {
            var printContents = document.getElementById('detailsModalBody').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            location.reload();
        }

        // Added: 2026-07-25 — 2nd modal (voucher detail) print
        function printGroupModal() {
            var printContents = document.getElementById('groupItemsModalBody').innerHTML;
            var originalContents = document.body.innerHTML;
            document.body.innerHTML = printContents;
            window.print();
            document.body.innerHTML = originalContents;
            location.reload();
        }

        // Added: 2026-07-25 — group-wise voucher detail Excel export
        function exportGroupToExcel() {
            var table = document.getElementById('groupExportTable');
            if (!table || typeof XLSX === 'undefined') {
                alert(
                    'Excel export library load hoyni. backend.pages.reports.excel partial e SheetJS include ache kina check korun.'
                );
                return;
            }
            var wb = XLSX.utils.table_to_book(table, {
                sheet: 'Details'
            });
            var titleText = $('#groupItemsModalTitle').text().trim().replace(/[\\\/:*?"<>|]/g, '') || 'Voucher_Details';
            XLSX.writeFile(wb, titleText + '.xlsx');
        }
    </script>

    @include('backend.pages.reports.excel')
@endsection
