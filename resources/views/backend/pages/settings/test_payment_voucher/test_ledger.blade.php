@extends('backend.layouts.master')
@section('title')
    Report - {{ $title }}
@endsection

@section('styles')
    <style>
        .bootstrap-switch-large {
            width: 200px;
        }

        .ledger-table {
            table-layout: fixed;
            width: 100%;
        }

        .ledger-table td,
        .ledger-table th {
            word-wrap: break-word;
            white-space: normal;
        }
    </style>
@endsection
@section('navbar-content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        Test Ledger Report </h1>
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
                    <form method="GET" action="{{ route('test.payment.voucher.ledger') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="account_id">Account</label>
                                    <select name="account_id" id="account_id" class="form-control select2">
                                        <x-account :setAccounts="$accounts" :selectVal="$selectedAccountId" />
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="start_date">Start Date</label>
                                    <input type="date" name="start_date" id="start_date" class="form-control"
                                        value="{{ request('start_date') ?? date('Y-m-d') }}">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="end_date">End Date</label>
                                    <input type="date" name="end_date" id="end_date" class="form-control"
                                        value="{{ request('end_date') ?? date('Y-m-d') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="mt-4 btn btn-primary">Search</button>
                            </div>

                        </div>
                    </form>
                </div>
            </div>
        </div>

        @if ($account)
            <div class="col-md-12">
                <div class="card card-default">
                    <div class="card-header no-print">
                        <h3 class="card-title">Test Ledger Report <span class="badge badge-warning">TEST — আসল রিপোর্ট
                                নয়</span></h3>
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
                                            <td style="text-align: center">
                                                @if (isset($companyInfo->logo))
                                                    <a href="{{ route('home') }}">
                                                        <img width="200px"
                                                            src="{{ asset('/backend/invoicelogo/' . $companyInfo->invoice_logo) }}"
                                                            style="" alt="">
                                                    </a>
                                                @endif
                                            </td>



                                            <td width="70%" style="text-align: center">
                                                <h3>{{ $account->account_name ?? '' }}</h3>
                                                <h4><b>From Date: {{ $startDate }}</b>, <b>To date:
                                                        {{ $endDate }} </b></h4>

                                            </td>
                                        </tr>
                                    </table>
                                    <table class="table table-bordered mt-2 ledger-table">
                                        <colgroup>
                                            <col style="width: 6%;"> {{-- Date --}}
                                            <col style="width: 7%;"> {{-- Type --}}
                                            <col style="width: 12%;"> {{-- Invoice (main + custom below) --}}
                                            <col style="width: 9%;"> {{-- Payment Invoice --}}
                                            <col style="width: 14%;"> {{-- Account Name --}}
                                            <col style="width: 18%;"> {{-- Description --}}
                                            <col style="width: 11%;"> {{-- Debit --}}
                                            <col style="width: 11%;"> {{-- Credit --}}
                                            <col style="width: 12%;"> {{-- Balance --}}
                                        </colgroup>
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Type</th>
                                                <th class="voucher-no-col">Invoice</th>
                                                <th class="custom-invoice-col">Reference</th>
                                                <th>Account Name</th>
                                                <th>Description</th>
                                                <th>Debit</th>
                                                <th>Credit</th>
                                                <th>Balance</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td colspan="8"><strong>Opening Balance</strong></td>

                                                @php
                                                    $ob = $openingBalance;
                                                    $obAbs = number_format(abs($ob), 2);
                                                    $obLabel =
                                                        $account->balance_type === 'debit'
                                                            ? ($ob >= 0
                                                                ? 'Dr'
                                                                : 'Cr')
                                                            : ($ob >= 0
                                                                ? 'Cr'
                                                                : 'Dr');
                                                @endphp


                                                <td>{{ $obAbs }} {{ $obLabel }}</td>

                                                {{-- <td>{{ number_format($openingBalance, 2) }}</td> --}}
                                            </tr>

                                            @foreach ($ledgerEntries as $entry)
                                                <tr>
                                                    <td>{{ $entry['date']->format('Y-m-d') }}</td>
                                                    <td><span
                                                            class="badge {{ ($entry['type_label'] ?? '') === 'Payment' ? 'badge-success' : (($entry['type_label'] ?? '') === 'Bill' ? 'badge-info' : 'badge-secondary') }}">{{ $entry['type_label'] ?? '' }}</span>
                                                    </td>
                                                    <td>
                                                        @if ($entry['voucher_url'])
                                                            <a href="javascript:void(0)"
                                                                class="voucher-link badge badge-info"
                                                                data-url="{{ $entry['voucher_url'] }}"
                                                                style="cursor: pointer; font-size: 0.85rem; padding: 5px 10px;">
                                                                {{ $entry['invoice'] }} <i class="fas fa-eye"></i>
                                                            </a>
                                                        @else
                                                            {{ $entry['invoice'] }}
                                                        @endif
                                                        @if ($entry['custom_invoice'] !== 'N/A' && !empty($entry['custom_invoice']))
                                                            <br><small
                                                                class="text-muted">{{ $entry['custom_invoice'] }}</small>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if (($entry['ref_kind'] ?? 'empty') === 'bill')
                                                            @if (!empty($entry['ref_url']))
                                                                <a href="{{ $entry['ref_url'] }}" target="_blank"><span
                                                                        class="badge badge-success">বিল:
                                                                        {{ $entry['bill_no'] }}</span></a>
                                                            @else
                                                                <span class="badge badge-success">বিল:
                                                                    {{ $entry['bill_no'] }}</span>
                                                            @endif
                                                        @elseif (($entry['ref_kind'] ?? 'empty') === 'ref')
                                                            @if (!empty($entry['ref_url']))
                                                                <a href="{{ $entry['ref_url'] }}" target="_blank"><span
                                                                        class="badge badge-info">Ref:
                                                                        {{ $entry['bill_no'] }}</span></a>
                                                            @else
                                                                <span class="badge badge-info">Ref:
                                                                    {{ $entry['bill_no'] }}</span>
                                                            @endif
                                                        @elseif (($entry['ref_kind'] ?? 'empty') === 'unmatched')
                                                            <span class="badge badge-danger">অমিল:
                                                                {{ $entry['bill_no'] }}</span>
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $entry['account_name'] }}</td>
                                                    <td>{{ $entry['description'] }}</td>
                                                    <td>{{ number_format($entry['debit'], 2) }}</td>
                                                    <td>{{ number_format($entry['credit'], 2) }}</td>
                                                    @php
                                                        $bal = $entry['balance'];
                                                        $balAbs = number_format(abs($bal), 2);
                                                        if ($account->balance_type === 'debit') {
                                                            $balLabel = $bal >= 0 ? 'Dr' : 'Cr';
                                                        } else {
                                                            $balLabel = $bal >= 0 ? 'Cr' : 'Dr';
                                                        }
                                                    @endphp
                                                    <td>{{ $balAbs }} {{ $balLabel }}</td>
                                                    {{-- <td>{{ number_format($entry['balance'], 2) }}</td> --}}
                                                </tr>
                                            @endforeach
                                            <tr>
                                                <td colspan="6"><strong>Closing Balance</strong></td>

                                                {{-- Closing Balance row --}}
                                                @php
                                                    $cb = $runningBalance;
                                                    $cbAbs = number_format(abs($cb), 2);
                                                    $cbLabel =
                                                        $account->balance_type === 'debit'
                                                            ? ($cb >= 0
                                                                ? 'Dr'
                                                                : 'Cr')
                                                            : ($cb >= 0
                                                                ? 'Cr'
                                                                : 'Dr');
                                                @endphp


                                                <td>{{ $ledgerSummary['total_debit'] ?? 0 }}</td>
                                                <td>{{ $ledgerSummary['total_credit'] ?? 0 }}</td>
                                                <td>{{ $cbAbs }} {{ $cbLabel }}</td>

                                                {{-- <td>{{ $ledgerSummary['total_debit'] ?? 0 }}</td>
                                               <td>{{ $ledgerSummary['total_credit'] ?? 0 }}</td> --}}
                                                {{-- <td>{{ number_format($runningBalance, 2) }}</td> --}}
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                @if (!empty($billSummary))
                                    <div class="col-12 mt-4">
                                        <h5>Bill-wise Summary — এই লেজারের বিলগুলো (এক নজরে)</h5>
                                        <table class="table table-bordered table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Bill No</th>
                                                    <th>Bill Date</th>
                                                    <th>Bill Amount</th>
                                                    <th>Paid (এই সময়ে)</th>
                                                    <th>Due (এখন)</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($billSummary as $b)
                                                    <tr>
                                                        <td><strong>{{ $b['bill_no'] }}</strong></td>
                                                        <td>{{ $b['date'] }}</td>
                                                        <td align="right">{{ number_format($b['amount'], 2) }}</td>
                                                        <td align="right">{{ number_format($b['paid_period'], 2) }}</td>
                                                        <td align="right">
                                                            <strong>{{ number_format($b['due'], 2) }}</strong>
                                                        </td>
                                                        <td><span
                                                                class="badge {{ $b['status'] === 'Paid' ? 'badge-success' : ($b['status'] === 'Partial' ? 'badge-warning' : 'badge-danger') }}">{{ $b['status'] }}</span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        <p class="text-muted">Due (এখন) = বিলের মোট − আজ পর্যন্ত মোট পেমেন্ট। এই লেজারের
                                            সময়ের বাইরের পেমেন্টও হিসাবে আছে।</p>
                                    </div>
                                @endif

                                @if (!empty($salesSummary))
                                    <div class="col-12 mt-4">
                                        <h5>Sales Bill-wise Summary — এই লেজারের সেলস বিলগুলো (এক নজরে)</h5>
                                        <table class="table table-bordered table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Bill No</th>
                                                    <th>Bill Date</th>
                                                    <th>Bill Amount</th>
                                                    <th>Received (এই সময়ে)</th>
                                                    <th>Adjustment</th>
                                                    <th>Due (এখন)</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($salesSummary as $b)
                                                    <tr>
                                                        <td><strong>{{ $b['bill_no'] }}</strong></td>
                                                        <td>{{ $b['date'] }}</td>
                                                        <td align="right">{{ number_format($b['amount'], 2) }}</td>
                                                        <td align="right">{{ number_format($b['received_period'], 2) }}
                                                        </td>
                                                        <td align="right">{{ number_format($b['adjustment'], 2) }}</td>
                                                        <td align="right">
                                                            <strong>{{ number_format($b['due'], 2) }}</strong>
                                                        </td>
                                                        <td><span
                                                                class="badge {{ $b['status'] === 'Paid' ? 'badge-success' : ($b['status'] === 'Partial' ? 'badge-warning' : 'badge-danger') }}">{{ $b['status'] }}</span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        <p class="text-muted">Due (এখন) = বিলের মোট − আজ পর্যন্ত মোট রিসিপ্ট − JV
                                            adjustment। JV adjustment = বিলের সাথে লিংক করা JV লাইন (Cr যোগ, Dr বাদ)। যেমন
                                            SV00192-তে ১০,০০০ ক্যাশ JV05663 দিয়ে Loan-এ গেছে, তাই Due ০।</p>
                                    </div>
                                @endif

                                @if (!empty($linkAudit) && array_sum(array_column($linkAudit, 'cnt')) > 0)
                                    <div class="col-12 mt-4">
                                        <h5>Link Audit — Reference-এর অবস্থা (DV/CV/JV রো)</h5>
                                        <table class="table table-bordered table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Reference</th>
                                                    <th>Rows</th>
                                                    <th>Dr মোট</th>
                                                    <th>Cr মোট</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td><span class="badge badge-success">বিল (PV/SV)</span></td>
                                                    <td>{{ $linkAudit['bill']['cnt'] }}</td>
                                                    <td align="right">{{ number_format($linkAudit['bill']['debit'], 2) }}
                                                    </td>
                                                    <td align="right">
                                                        {{ number_format($linkAudit['bill']['credit'], 2) }}</td>
                                                </tr>
                                                <tr>
                                                    <td><span class="badge badge-info">Ref ভাউচার (DV/CV/JV/CON)</span>
                                                    </td>
                                                    <td>{{ $linkAudit['ref']['cnt'] }}</td>
                                                    <td align="right">{{ number_format($linkAudit['ref']['debit'], 2) }}
                                                    </td>
                                                    <td align="right">{{ number_format($linkAudit['ref']['credit'], 2) }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><span class="badge badge-danger">অমিল সংখ্যা</span></td>
                                                    <td>{{ $linkAudit['unmatched']['cnt'] }}</td>
                                                    <td align="right">
                                                        {{ number_format($linkAudit['unmatched']['debit'], 2) }}</td>
                                                    <td align="right">
                                                        {{ number_format($linkAudit['unmatched']['credit'], 2) }}</td>
                                                </tr>
                                                <tr>
                                                    <td><span class="text-muted">খালি (আগাম/খরচ)</span></td>
                                                    <td>{{ $linkAudit['empty']['cnt'] }}</td>
                                                    <td align="right">
                                                        {{ number_format($linkAudit['empty']['debit'], 2) }}</td>
                                                    <td align="right">
                                                        {{ number_format($linkAudit['empty']['credit'], 2) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                        <p class="text-muted">বিল = কেনা/বেচা বিলের লিংক (Due হিসাবে ধরা হয়)। Ref ভাউচার =
                                            LC চার্জ, লোন গ্রুপ, adjustment-এর মতো মূল ভাউচারের reference (Due-তে ধরা হয়
                                            না)। খালি = আগাম/খরচ — স্বাভাবিক।</p>
                                    </div>
                                @endif

                                @if (!empty($advancePayments))
                                    <div class="col-12 mt-4">
                                        <h5>Advance ও অন্যান্য পেমেন্ট (বিল ছাড়া)</h5>
                                        <table class="table table-bordered table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Voucher No</th>
                                                    <th>Date</th>
                                                    <th>Amount</th>
                                                    <th>Description</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($advancePayments as $a)
                                                    <tr>
                                                        <td><strong>{{ $a['invoice'] }}</strong></td>
                                                        <td>{{ $a['date']->format('Y-m-d') }}</td>
                                                        <td align="right">{{ number_format($a['amount'], 2) }}</td>
                                                        <td>{{ $a['description'] }}</td>
                                                    </tr>
                                                @endforeach
                                                <tr>
                                                    <td colspan="2" align="right"><strong>মোট</strong></td>
                                                    <td align="right">
                                                        <strong>{{ number_format($advanceTotal, 2) }}</strong>
                                                    </td>
                                                    <td></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                        <p class="text-muted">এগুলো স্বাভাবিক — সাপ্লায়ার বা এমপ্লয়িকে আগাম দেওয়া, বা
                                            বিল ছাড়া পেমেন্ট। ভুল নয়।</p>
                                    </div>
                                @endif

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
        @endif



    </div>

    <div class="modal fade" id="voucherModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl" role="document" style="max-width: 90%;">
            <div class="modal-content" style="height: 90vh;">
                <div class="modal-header">
                    <h5 class="modal-title">Voucher Details</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-0" style="height: 100%; position: relative;">
                    <div id="voucherLoader"
                        style="
                    position: absolute;
                    top: 0; left: 0; right: 0; bottom: 0;
                    background: #fff;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    z-index: 10;
                ">
                        <div class="text-center">
                            <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                                <span class="sr-only">Loading...</span>
                            </div>
                            <p class="mt-2 text-muted">Loading voucher details...</p>
                        </div>
                    </div>
                    <iframe id="voucherIframe" src="" style="width:100%; height:100%; border:none;"></iframe>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    @include('backend.pages.reports.excel')
    <script>
        $(document).on('click', '.voucher-link', function() {
            const url = $(this).data('url');
            $('#voucherLoader').show();
            $('#voucherIframe').hide();
            $('#voucherIframe').attr('src', url);
            $('#voucherModal').modal('show');
        });


        $('#voucherIframe').on('load', function() {
            $('#voucherLoader').hide();
            $('#voucherIframe').show();
        });


        $('#voucherModal').on('hidden.bs.modal', function() {
            $('#voucherIframe').attr('src', '').hide();
            $('#voucherLoader').show();
        });
    </script>
@endsection
