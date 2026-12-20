@extends('backend.layouts.master')
@section('title')
    Report - {{ $title }}
@endsection

@section('styles')
    <style>
        .bootstrap-switch-large {
            width: 200px;
        }
    </style>
@endsection
@section('navbar-content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        {{ $title }} </h1>
                </div><!-- /.col -->
            </div><!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>
@endsection

@section('admin-content')
    <div class="row">
        <div class="col-md-12 no-print">
            <div class="card card-default">
                <div class="card-body">
                    <form method="GET" action="{{ route('report.group-ledger-list') }}" id="group-ledger-filter-form">
                        <input type="hidden" name="account_id" id="selected_account_id" value="{{ request('account_id') }}">

                        <div class="row mt-2">
                            <div class="col-md-3 col-sm-6">
                                <label>Start Date</label>
                                <input type="date" name="start_date" class="form-control"
                                    value="{{ request('start_date') }}">
                            </div>

                            <div class="col-md-3 col-sm-6">
                                <label>End Date</label>
                                <input type="date" name="end_date" class="form-control"
                                    value="{{ request('end_date') }}">
                            </div>
                            <div class="col-md-2 mt-4">
                                <button class="btn btn-primary">Search</button>
                            </div>
                        </div>

                        <div class="row" id="group-select-wrapper">

                            @if (!empty($filterChain))
                                @foreach ($filterChain as $level => $step)
                                    <div class="col-md-3 col-sm-6 mb-2 {{ $level > 0 ? 'dynamic-group' : '' }}">
                                        <label>{{ $level === 0 ? 'Select Group' : 'Select Sub Group' }}</label>
                                        <select
                                            class="form-control select2 {{ $level > 0 ? 'sub_group' : '' }}"
                                            @if ($level === 0) id="main_group" @endif>
                                            <option value="">-- Select {{ $level === 0 ? 'Group' : 'Sub Group' }} --
                                            </option>
                                            @foreach ($step['options'] as $group)
                                                <option value="{{ $group->id }}"
                                                    {{ $group->id == $step['selected'] ? 'selected' : '' }}>
                                                    {{ $group->accountCode }} - {{ $group->account_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endforeach
                            @else
                                <div class="col-md-3 col-sm-6 mb-2">
                                    <label>Select Group</label>
                                    <select id="main_group" class="form-control select2">
                                        <option value="">-- Select Group --</option>
                                        @foreach ($mainGroups as $group)
                                            <option value="{{ $group->id }}">
                                                {{ $group->accountCode }} - {{ $group->account_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                        </div>



                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="card card-default">
                <div class="card-header no-print">
                    <h3 class="card-title">Group Ledger</h3>
                    <a onclick="window.print()" target="_blank" class="btn btn-default float-right my-2 no-print"><i
                            class="fas fa-print"></i>Print</a>
                    <button type="button" id="exportExcelBtn" class="btn btn-success float-right my-2 no-print mr-2">
                        <i class="fas fa-file-excel"></i> Excel
                    </button>
                    <div id="tableActions" class=" float-right my-2 no-print"></div>
                </div>

                <div class="card-body">

                    <div class="invoice p-3 mb-3">
                        <div class="row">
                            <div class="col-12 table-responsive">
                                <table class="table  table-bordered">
                                    <tr>
                                        <td style="text-align: center">
                                            @if (isset($companyInfo->logo))
                                                <a href="{{ route('home') }}">
                                                    <img width="200px"
                                                        src="{{ asset('/backend/invoicelogo/' . $companyInfo->invoice_logo) }}"
                                                        style="" alt="">
                                                </a>
                                            @endif
                                        </td>
                                        {{-- <td width="70%" style="text-align: center">
                                                <h3>{{ $account->account_name ?? 'Expance' }}</h3>
                                                <h4><b>From Date: {{ $startDate ?? '00-01-2026' }}</b>, <b>To date:
                                                        {{ $endDate  ?? '00-01-2026' }} </b></h4>

                                            </td> --}}

                                        <td width="70%" style="text-align: center">
                                            <h3 id="selected-account-name">Ledger Name</h3>
                                            <h4>
                                                <b>From Date: <span
                                                        id="display-start-date">{{ request('start_date') ?? date('Y-m-d', strtotime('-30 days')) }}</span></b>,
                                                <b>To Date: <span
                                                        id="display-end-date">{{ request('end_date') ?? date('Y-m-d') }}</span></b>
                                            </h4>
                                        </td>
                                    </tr>
                                </table>

                                <table class="table table-bordered table-striped">

                                    <thead id="ledger-table-head">
                                        <tr>
                                            <th>Ledger Name</th>
                                            <th>Code</th>
                                            <th>Opening Balance</th>
                                            <th>Debit (Period)</th>
                                            <th>Credit (Period)</th>
                                            <th>Closing Balance</th>
                                        </tr>
                                    </thead>
                                    <tbody id="ledger-table-body">
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">Please select a group to view
                                                data</td>
                                        </tr>
                                    </tbody>
                                </table>

                            </div>

                            <div class="col-4  float-left">
                                <br>
                                <br>

                                <p>Prepared By:_____________<br />
                                    Date:____________________
                                </p>
                            </div>
                            <div class="col-6 text-center">
                            </div>
                            <div class="col-2  ">
                                <br>
                                <br>
                                <p>Approved By:________________<br />
                                    Date:_________________</p>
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script>
        $(document).ready(function() {

            let currentLedgerData = null; // stores last loaded data for excel export

            // select2 initialize
            $('.select2').select2();

            // Auto-load when the page opens with a group already selected
            // (after Search / reload, the chain is rebuilt server-side).
            let initialId = getSelectedAccountId();
            if (initialId) {
                let initialText = getSelectedAccountLabel();
                if (initialText) $('#selected-account-name').text(initialText);
                $('#selected_account_id').val(initialId);
                fetchSubGroups(initialId);
                loadLedgerTable(initialId);
            }

            // Ensure Search submit always sends the deepest selected non-empty account_id.
            $('#group-ledger-filter-form').on('submit', function() {
                $('#selected_account_id').val(getSelectedAccountId());
            });

            // ─── Sub Group Dynamic Load ───
            $(document).on('change', '#main_group, .sub_group', function() {

                let parent_id = $(this).val();
                let selectedText = $(this).find('option:selected').text()
                    .trim();
                let currentCol = $(this).closest('.col-md-3');
                currentCol.nextAll('.dynamic-group').remove();

                $('#selected_account_id').val(getSelectedAccountId());

                if (parent_id == '') {
                    $('#selected-account-name').text('-- Select a Group --');
                    $('#ledger-table-body').html(`
    <tr>
        <td colspan="6" class="text-center text-muted">No sub-groups or ledgers found</td>
    </tr>
    `);
                    return;
                }

                $('#selected-account-name').text(selectedText);

                fetchSubGroups(parent_id);
                loadLedgerTable(parent_id);
            });


            $(document).on('change', 'input[name="start_date"], input[name="end_date"]', function() {
                $('#display-start-date').text($('input[name="start_date"]').val());
                $('#display-end-date').text($('input[name="end_date"]').val());

                let account_id = getSelectedAccountId();
                if (account_id) loadLedgerTable(account_id);
            });

            function fetchSubGroups(parent_id) {
                $.ajax({
                    url: "{{ route('get.sub.groups') }}",
                    type: "GET",
                    data: {
                        parent_id: parent_id
                    },
                    success: function(data) {
                        if (data.length > 0) {
                            let html = `
    <div class="col-md-3 col-sm-6 mb-2 dynamic-group">
        <label>Select Sub Group</label>
        <select class="form-control select2 sub_group">
            <option value="">-- Select Sub Group --</option>`;

                            data.forEach(function(item) {
                                html +=
                                    `<option value="${item.id}">${item.accountCode} - ${item.account_name}</option>`;
                            });

                            html += `
        </select>
    </div>`;
                            $('#group-select-wrapper').append(html);
                            $('.select2').select2();
                        }
                    }
                });
            }

            function getSelectedAccountId() {
                let selected = '';
                $('#group-select-wrapper select').each(function() {
                    let val = $(this).val();
                    if (val) {
                        selected = val;
                    }
                });
                return selected;
            }

            function getSelectedAccountLabel() {
                let label = '';
                $('#group-select-wrapper select').each(function() {
                    if ($(this).val()) {
                        label = $(this).find('option:selected').text().trim();
                    }
                });
                return label;
            }

            function setGroupHead() {
                $('#ledger-table-head').html(`
        <tr>
            <th>Ledger Name</th>
            <th>Code</th>
            <th>Opening Balance</th>
            <th>Debit (Period)</th>
            <th>Credit (Period)</th>
            <th>Closing Balance</th>
        </tr>`);
            }

            // Single ledger view: this account's own transactions.
            function renderLedgerTable(data) {
                $('#ledger-table-head').html(`
        <tr>
            <th>Date</th>
            <th>Voucher</th>
            <th>Description</th>
            <th>Debit</th>
            <th>Credit</th>
            <th>Balance</th>
        </tr>`);

                let totalDebit = 0;
                let totalCredit = 0;
                let rows = `
        <tr class="table-active fw-bold">
            <td colspan="3"><strong>Opening Balance</strong></td>
            <td></td>
            <td></td>
            <td class="text-right"><strong>${formatNumber(data.opening_balance)}</strong></td>
        </tr>`;
                data.entries.forEach(function(e) {
                    totalDebit += parseFloat(e.debit) || 0;
                    totalCredit += parseFloat(e.credit) || 0;
                    rows += `
        <tr>
            <td>${e.date}</td>
            <td>${e.voucher}</td>
            <td>${e.description ?? ''}</td>
            <td class="text-right">${formatNumber(e.debit)}</td>
            <td class="text-right">${formatNumber(e.credit)}</td>
            <td class="text-right fw-bold">${formatNumber(e.balance)}</td>
        </tr>`;
                });
                rows += `
        <tr class="table-active fw-bold">
            <td colspan="3"><strong>Closing Balance</strong></td>
            <td class="text-right"><strong>${formatNumber(totalDebit)}</strong></td>
            <td class="text-right"><strong>${formatNumber(totalCredit)}</strong></td>
            <td class="text-right"><strong>${formatNumber(data.closing_balance)}</strong></td>
        </tr>`;

                $('#ledger-table-body').html(rows);
            }

            function loadLedgerTable(account_id) {
                let start_date = $('input[name="start_date"]').val();
                let end_date = $('input[name="end_date"]').val();

                $('#ledger-table-body').html(`
    <tr>
        <td colspan="6" class="text-center">
            <i class="fas fa-spinner fa-spin"></i> Loading...
        </td>
    </tr>
    `);

                $.ajax({
                    url: "{{ route('group-ledger-data') }}",
                    type: "GET",
                    data: {
                        account_id: account_id,
                        start_date: start_date,
                        end_date: end_date
                    },
                    success: function(data) {
                        currentLedgerData = data; // save for excel export

                        // Single ledger: show this account's own transactions.
                        if (data.type === 'ledger') {
                            renderLedgerTable(data);
                            return;
                        }

                        setGroupHead();

                        if (!data.subLedgers || data.subLedgers.length === 0) {
                            $('#ledger-table-body').html(`
    <tr>
        <td colspan="6" class="text-center text-muted">No sub-groups or ledgers found</td>
    </tr>
    `);
                            return;
                        }

                        let rows = '';
                        data.subLedgers.forEach(function(sub) {
                            let closingClass = sub.closing_balance >= 0 ? 'text-success' :
                                'text-danger';
                            rows += `
    <tr>
        <td>${sub.account_name}</td>
        <td>${sub.accountCode ?? sub.account_code ?? ''}</td>
        <td class="text-right">${formatNumber(sub.opening_balance)}</td>
        <td class="text-right">${formatNumber(sub.period_debit)}</td>
        <td class="text-right">${formatNumber(sub.period_credit)}</td>
        <td class="text-right fw-bold ${closingClass}">${formatNumber(sub.closing_balance)}</td>
    </tr>`;
                        });

                        // Summary row (closing comes from the server, balance-type aware)
                        rows += `
    <tr class="table-active fw-bold">
        <td colspan="2"><strong>Group Total</strong></td>
        <td class="text-right"><strong>${formatNumber(data.summary.total_opening_balance)}</strong></td>
        <td class="text-right"><strong>${formatNumber(data.summary.total_debit)}</strong></td>
        <td class="text-right"><strong>${formatNumber(data.summary.total_credit)}</strong></td>
        <td class="text-right"><strong>${formatNumber(data.summary.total_closing)}</strong></td>
    </tr>`;

                        $('#ledger-table-body').html(rows);
                    },
                    error: function() {
                        $('#ledger-table-body').html(`
    <tr>
        <td colspan="6" class="text-center text-danger">Something went wrong!</td>
    </tr>
    `);
                    }
                });
            }

            // Number format helper
            function formatNumber(num) {
                num = parseFloat(num) || 0;
                return num.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            }

            $('#exportExcelBtn').on('click', function() {
                if (!currentLedgerData || (currentLedgerData.type !== 'ledger' && (!currentLedgerData
                        .subLedgers ||
                        currentLedgerData.subLedgers.length === 0))) {
                    alert(
                        'অনুগ্রহ করে প্রথমে একটি Group সিলেক্ট করুন এবং ডেটা লোড হওয়া পর্যন্ত অপেক্ষা করুন'
                    );
                    return;
                }

                let accountName = $('#selected-account-name').text().trim() || 'Group Ledger';
                let startDate = $('input[name="start_date"]').val() || $('#display-start-date').text();
                let endDate = $('input[name="end_date"]').val() || $('#display-end-date').text();

                // ── Build sheet data as array-of-arrays ──
                let aoa = [];
                aoa.push([accountName]);
                aoa.push(['From Date: ' + startDate, '', 'To Date: ' + endDate]);
                aoa.push([]); // blank spacer row

                if (currentLedgerData.type === 'ledger') {
                    aoa.push(['Date', 'Voucher', 'Description', 'Debit', 'Credit', 'Balance']);
                    aoa.push(['Opening Balance', '', '', '', '',
                        Number(currentLedgerData.opening_balance) || 0
                    ]);
                    let totalDebit = 0;
                    let totalCredit = 0;
                    currentLedgerData.entries.forEach(function(e) {
                        totalDebit += Number(e.debit) || 0;
                        totalCredit += Number(e.credit) || 0;
                        aoa.push([
                            e.date,
                            e.voucher,
                            e.description ?? '',
                            Number(e.debit) || 0,
                            Number(e.credit) || 0,
                            Number(e.balance) || 0
                        ]);
                    });
                    aoa.push(['Closing Balance', '', '', totalDebit, totalCredit,
                        Number(currentLedgerData.closing_balance) || 0
                    ]);
                } else {
                    aoa.push(['Ledger Name', 'Code', 'Opening Balance', 'Debit (Period)', 'Credit (Period)',
                        'Closing Balance'
                    ]);

                    currentLedgerData.subLedgers.forEach(function(sub) {
                        aoa.push([
                            sub.account_name,
                            sub.accountCode ?? sub.account_code ?? '',
                            Number(sub.opening_balance) || 0,
                            Number(sub.period_debit) || 0,
                            Number(sub.period_credit) || 0,
                            Number(sub.closing_balance) || 0
                        ]);
                    });

                    let s = currentLedgerData.summary;
                    aoa.push([
                        'Group Total', '',
                        Number(s.total_opening_balance) || 0,
                        Number(s.total_debit) || 0,
                        Number(s.total_credit) || 0,
                        Number(s.total_closing) || 0
                    ]);
                }

                let ws = XLSX.utils.aoa_to_sheet(aoa);

                // ── Merge title & date rows across all 6 columns ──
                ws['!merges'] = [{
                        s: {
                            r: 0,
                            c: 0
                        },
                        e: {
                            r: 0,
                            c: 5
                        }
                    }, // title row
                    {
                        s: {
                            r: 1,
                            c: 0
                        },
                        e: {
                            r: 1,
                            c: 1
                        }
                    }, // from date
                    {
                        s: {
                            r: 1,
                            c: 2
                        },
                        e: {
                            r: 1,
                            c: 5
                        }
                    } // to date
                ];

                // ── Column widths ──
                if (currentLedgerData.type === 'ledger') {
                    ws['!cols'] = [{
                            wch: 12
                        }, // Date
                        {
                            wch: 14
                        }, // Voucher
                        {
                            wch: 30
                        }, // Description
                        {
                            wch: 16
                        }, // Debit
                        {
                            wch: 16
                        }, // Credit
                        {
                            wch: 16
                        } // Balance
                    ];
                } else {
                    ws['!cols'] = [{
                            wch: 28
                        }, // Ledger Name
                        {
                            wch: 12
                        }, // Code
                        {
                            wch: 16
                        }, // Opening Balance
                        {
                            wch: 16
                        }, // Debit
                        {
                            wch: 16
                        }, // Credit
                        {
                            wch: 16
                        } // Closing Balance
                    ];
                }

                // ── Number format + bold header/total row ──
                let headerRowIdx = 3; // 0-indexed row of "Ledger Name..." header
                let totalRowIdx = aoa.length - 1;
                let range = XLSX.utils.decode_range(ws['!ref']);

                for (let R = range.s.r; R <= range.e.r; R++) {
                    for (let C = range.s.c; C <= range.e.c; C++) {
                        let cellRef = XLSX.utils.encode_cell({
                            r: R,
                            c: C
                        });
                        let cell = ws[cellRef];
                        if (!cell) continue;

                        // Bold: title, header row, total row
                        if (R === 0 || R === headerRowIdx || R === totalRowIdx) {
                            cell.s = cell.s || {};
                            cell.s.font = {
                                bold: true
                            };
                        }

                        // Number format for the 4 numeric columns (C, D, E, F => index 2..5)
                        if (R > headerRowIdx && C >= 2 && C <= 5 && typeof cell.v === 'number') {
                            cell.z = '#,##0.00';
                        }
                    }
                }

                let wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Ledger');

                let fileName = accountName.replace(/[^a-zA-Z0-9]/g, '_') + '_' +
                    (startDate || '').replace(/[^0-9]/g, '') + '_to_' +
                    (endDate || '').replace(/[^0-9]/g, '') + '.xlsx';

                XLSX.writeFile(wb, fileName);
            });

        });
    </script>
    @include('backend.pages.reports.excel')
@endsection
