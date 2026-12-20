@extends('backend.layouts.master')

@section('title')
    Account - {{ $title }}
@endsection

@section('navbar-content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Account</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active"><span>Test Payment Voucher List</span></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('admin-content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-default">
                <div class="card-header">
                    <h3 class="card-title">Test Payment Voucher List (সর্বশেষ ৫০টা)</h3>
                    <div class="card-tools">
                        <a class="btn btn-default" href="{{ route('test.payment.voucher.ledger') }}"><i
                                class="fa fa-book"></i>
                            Test Ledger Report</a>
                        <a class="btn btn-default" href="{{ route('test.payment.voucher.create') }}"><i
                                class="fa fa-plus"></i>
                            Add New Test Payment Voucher</a>
                    </div>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Voucher No</th>
                                    <th>Date</th>
                                    <th>Supplier ID</th>
                                    <th>Note</th>
                                    <th>Lines</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($vouchers as $voucher)
                                    <tr>
                                        <td>{{ $voucher->voucher_no }}</td>
                                        <td>{{ $voucher->date }}</td>
                                        <td>{{ $voucher->supplier_id }}</td>
                                        <td>{{ $voucher->note }}</td>
                                        <td>{{ $voucher->details->count() }}</td>
                                        <td>{{ $voucher->approve ? 'Approved' : 'Pending' }}</td>
                                        <td>
                                            <a class="btn btn-sm btn-info"
                                                href="{{ route('test.payment.voucher.show', $voucher->id) }}">View
                                                (Test)
                                            </a>
                                            @if (!$voucher->approve)
                                                <a class="btn btn-sm btn-success"
                                                    href="{{ route('test.payment.voucher.approve', $voucher->id) }}"
                                                    onclick="return confirm('Approve করলে ledger-এ post হবে। নিশ্চিত?')">Approve</a>
                                            @endif
                                            <a class="btn btn-sm btn-danger"
                                                href="{{ route('settings.dabit.voucher.destroy', $voucher->id) }}"
                                                onclick="return confirm('টেস্ট ভাউচারটা মুছে ফেলবে?')">Delete</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center">কোনো ভাউচার নেই — Add New থেকে বানাও।</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <p class="text-muted">মনে রাখবে: এগুলো আসল <code>dabit_vouchers</code> টেবিলের ভাউচার — Approve করলে আসল
                        ledger-এ post হবে। টেস্ট শেষে Delete করে দেবে।</p>
                </div>
            </div>
        </div>
    </div>
@endsection
