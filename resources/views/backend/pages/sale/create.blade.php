@extends('backend.layouts.master')
@section('title')
    inventory - {{ $title }}
@endsection

@section('styles')
    <style>
        .bootstrap-switch-large {
            width: 200px;
        }

        .sale-item-table-wrapper {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        #show_item {
            min-width: 900px;
        }

        textarea[name="narration"] {
            width: 100% !important;
            max-width: 100%;
        }

        .select2-container {
            width: 100% !important;
        }

        .select2-container .select2-selection--single {
            height: 38px !important;
            min-height: 38px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 38px !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
        }

        @media (max-width: 767px) {
            .form-row>[class*="col-"] {
                margin-bottom: 10px;
            }

            .card-body {
                padding: 10px;
            }

            .btn-group-toggle {
                display: flex;
                flex-wrap: wrap;
            }

            #show_item {
                min-width: 800px;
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
                        Sale </h1>
                </div><!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                        @if (helper::roleAccess('sale.sale.index'))
                            <li class="breadcrumb-item"><a href="{{ route('sale.sale.index') }}">Sale</a></li>
                        @endif
                        <li class="breadcrumb-item active"><span>Sale List</span></li>
                    </ol>
                </div><!-- /.col -->
            </div><!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>
@endsection

@section('admin-content')
    <div class="row">
        <div class="col-md-12">
            <div class="card card-default">
                <div class="card-header">
                    <h3 class="card-title">New Sale Create</h3>
                </div>
                <div class="card-body">
                    {{-- CHANGED: id="saleForm" added --}}
                    <form class="needs-validation" id="saleForm" method="POST" action="{{ route('sale.sale.store') }}"
                        novalidate>
                        @csrf
                        <div class="form-row">
                            <div class="col-md-2 col-sm-6 col-12 mb-3">
                                <label for="validationCustom01">Invoice Number :</label>
                                <input class="bg-green form-control" readonly=""
                                    style="padding: 5px; font-weight : bold; width: 100%" value="{{ $invoice_no }} "
                                    for="validationCustom01">
                                <input type="hidden" name="invoice_no" class="form-control" id=""
                                    value="{{ $invoice_no }}">
                            </div>
                            <div class="col-md-2 col-sm-6 col-12 mb-3">
                                <label for="validationCustom01">Po Number :</label>
                                <input type="text" name="po_invoice" class="form-control">
                            </div>
                            <div class="col-md-2 col-sm-6 col-12 mb-3">
                                <label>Po Date:</label>
                                <div class="input-group date" id="reservationdate1" data-target-input="nearest">
                                    <input type="text" name="po_date" data-toggle="datetimepicker"
                                        value="{{ date('YYYY-mm-dd') }}" class="form-control datetimepicker-input"
                                        data-target="#reservationdate1" />
                                    <div class="input-group-append" data-target="#reservationdate1"
                                        data-toggle="datetimepicker">
                                        <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                    </div>
                                </div>
                                @error('date')
                                    <span class=" error text-red text-bold">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-md-2 col-sm-6 col-12 mb-3">
                                <label>Date:</label>
                                <div class="input-group date" id="reservationdate" data-target-input="nearest">
                                    <input type="text" name="date" data-toggle="datetimepicker"
                                        value="{{ date('YYYY-mm-dd') }}" class="form-control datetimepicker-input"
                                        data-target="#reservationdate" />
                                    <div class="input-group-append" data-target="#reservationdate"
                                        data-toggle="datetimepicker">
                                        <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                    </div>
                                </div>
                                @error('date')
                                    <span class=" error text-red text-bold">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="col-md-2 col-sm-6 col-12 mb-3">
                                <label for="validationCustom01">Branch * :</label>
                                {{-- CHANGED: required added --}}
                                <select class="form-control select2" id="branch_id" name="branch_id" required
                                    onchange="getWarehousesByBranch(this.value)">
                                    <option selected disabled value="">--Select Branch--</option>
                                    @foreach ($branch as $key => $value)
                                        <option value="{{ $value->id }}">
                                            {{ $value->branchCode . ' - ' . $value->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('branch_id')
                                    <span class="error text-red text-bold">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="col-md-2 col-sm-6 col-12 mb-3">
                                <label for="validationCustom02">Warehouse * :</label>
                                {{-- CHANGED: required added --}}
                                <select class="form-control select2" id="warehouse_id" name="warehouse_id" required>
                                    <option selected disabled value="">--Select Branch First--</option>
                                </select>

                                <input type="hidden" name="warehouse_source" id="warehouse_source" value="">

                                @error('warehouse_id')
                                    <span class="error text-red text-bold">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="col-md-2 col-sm-6 col-12 mb-3">
                                <label for="ledger_id">Ledger * :
                                    <button type="button" class="btn btn-sm btn-primary ml-2" data-toggle="modal"
                                        data-target="#addCustomerModel">
                                        +
                                    </button>
                                </label>
                                {{-- CHANGED: required added --}}
                                <select class="form-control select2" name="ledger_id" id="ledger_id" required>
                                    <option selected disabled value="">--Select Ledger--</option>
                                    <x-account :setAccounts="$ledgers" />
                                </select>
                                @error('ledger_id')
                                    <span class=" error text-red text-bold">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="col-md-2 col-sm-6 col-12 mb-3">
                                {{-- CHANGED: label * added, placeholder option added --}}
                                <label for="sales_person_id">Sales Representative * :</label>

                                <select class="form-control select2" id="sales_person_id" name="sales_person_id"
                                    required>
                                    <option selected disabled value="">--Select Sales Representative--</option>

                                    @foreach ($employees as $employee)
                                        <option value="{{ $employee->id }}">
                                            {{ $employee->id_card . ' - ' . $employee->name }}
                                        </option>
                                    @endforeach

                                </select>

                                @error('sales_person_id')
                                    <span class="error text-red text-bold">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="col-md-2 col-sm-6 col-12 mb-3">
                                <label for="validationCustom01">Balance * :</label>
                                <input type="text" id="customer_currentBalance" class="form-control" readonly>
                            </div>
                            <div class="col-md-2 col-sm-6 col-12 mb-3">
                                <label for="validationCustom01">Payment Type * :</label>
                                <br>
                                <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                    <label class="btn bg-olive">
                                        <input type="radio" name="payment_type" value="Due"
                                            onchange="getCustomerBalance('Due')" checked id="option3"
                                            autocomplete="off"> Due
                                    </label>
                                </div>
                                <input type="hidden" id="paymentType">
                                <input type="hidden" id="expireData">
                            </div>
                        </div>

                        <!-- Modified: 2026-09-01 - broken table-in-table layout replaced with Bootstrap grid for full responsiveness -->
                        <div class="row mt-3">
                            <div class="col-12">
                                <h5>Sales Item</h5>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <div class="panel panel-default">
                                    <div class="panel-body">
                                        <div class="table-responsive sale-item-table-wrapper">
                                            <table class="table table-bordered table-hover tableAddItem" id="show_item">
                                                <thead>
                                                    <tr>
                                                        <th nowrap style="width:15%" align="center" id="">
                                                            <strong>Product Category <span style="color:red;">
                                                                    *</span></strong>
                                                        </th>
                                                        <th nowrap style="width:15%" align="center" id="">
                                                            <strong>Product <span style="color:red;">
                                                                    *</span></strong>
                                                        </th>
                                                        <th nowrap style="width:11%" align="center">
                                                            <strong>Type <span style="color:red;">
                                                                    *</span></strong>
                                                        </th>
                                                        <th nowrap style="width:11%" align="center">
                                                            <strong>Quantity <span style="color:red;">
                                                                    *</span></strong>
                                                        </th>
                                                        <th nowrap style="width:11%" align="center">
                                                            <strong>Vat <span style="color:red;">
                                                                    *</span></strong>
                                                        </th>
                                                        <th nowrap style="width:12%" align="center">
                                                            <strong>Unit
                                                                Price(BDT) <span style="color:red;">
                                                                    *</span></strong>
                                                        </th>
                                                        <th nowrap style="width:13%" align="center">
                                                            <strong>Total Price(BDT) <span style="color:red;">
                                                                    *</span></strong>
                                                        </th>
                                                        <th align="center" style="width:5%">
                                                            <strong>Action</strong>
                                                        </th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <td id="product_td">
                                                            <select onchange="getProductList(this.value)"
                                                                class="select2 form-control catName"
                                                                id="form-field-select-3"
                                                                data-placeholder="Search Category">
                                                                <option disabled selected>--- Select Category
                                                                    ---</option>
                                                                <?php foreach ($category_info as $eachInfo) : ?>
                                                                <option catName="{{ $eachInfo->name }}"
                                                                    value="{{ $eachInfo->id }}">
                                                                    {{ $eachInfo->name }}</option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </td>
                                                        <td id="product_td_2">
                                                            <select class="select2 form-control proName" id="productID"
                                                                data-placeholder="Search Product"
                                                                onchange="getUnitPrice(this.value)">
                                                                <option disabled selected>---Select Product---
                                                                </option>
                                                            </select>
                                                            <span class="text-success purchaseprice"></span>
                                                        </td>
                                                        <td>
                                                            <select class="select2 form-control purchasetype"
                                                                id="purchasetype" data-placeholder="Search Product"
                                                                onchange="getUnitPrice(this.value)">
                                                                @foreach (config('purchaseType') as $key => $value)
                                                                    <option value="{{ $key }}">
                                                                        {{ $value }}</option>
                                                                @endforeach
                                                            </select>
                                                            <span class="text-success purchasetypeerror"></span>
                                                        </td>
                                                        <td>
                                                            <input type="text" readonly class="form-control"
                                                                style="height: 20px;" id="currentStock" placeholder="0">
                                                            <input type="text" style="height: 20px;"
                                                                class="form-control qty" id="qty"
                                                                onkeyup="qtyPriceCal();" placeholder="0">
                                                        </td>
                                                        <td>
                                                            <input type="text" class="form-control text-right vat"
                                                                id="vat" onkeyup="qtyPriceCal();"
                                                                placeholder="0.00">
                                                        </td>
                                                        <td>
                                                            <input type="text"
                                                                class="form-control text-right  unitprice" id="unitpice"
                                                                onkeyup="qtyPriceCal();" placeholder="0.00">
                                                        </td>
                                                        <td><input type="text"
                                                                class="form-control text-right ttlamount total"
                                                                id="total" placeholder="0.00" readonly="readonly">
                                                        </td>
                                                        <td>
                                                            <a id="add_item" class="btn btn-info form-control"
                                                                href="javascript:;" title="Add Item">
                                                                <i class="fa fa-plus"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                                <tfoot>
                                                    <tr>
                                                        <td align="right"><strong>Sub-Total(BDT)</strong></td>
                                                        <td align="right"><strong class=""></strong>
                                                        </td>
                                                        <td align="right"><strong class=""></strong></td>
                                                        <td align="right">
                                                            <strong class="ttlqty"></strong>
                                                        </td>
                                                        <td align="right">
                                                            <strong class="ttlvat"></strong>
                                                        </td>
                                                        <td align="right"><strong class=""></strong>
                                                        </td>
                                                        <td align="right"><strong class="grandtotal"></strong>
                                                        </td>
                                                        <td align="right"><strong class=""></strong>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-8 col-12 mb-3">
                                <textarea class="form-control" name="narration" placeholder="Note......" rows="8"></textarea>
                            </div>
                            <div class="col-md-4 col-12 mb-3">
                                <div class="panel panel-default">
                                    <div class="panel-body">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover">
                                                <tbody>
                                                    <tr>
                                                        <td nowrap align="right">
                                                            <strong>Total </strong>
                                                        </td>
                                                        <td align="right"> <strong id="gtoal"
                                                                class="grandtotal"></strong>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td nowrap align="right">
                                                            <strong>Discount ( -
                                                                )</strong>
                                                        </td>
                                                        <td>
                                                            <div class="input-group">
                                                                <input type="text" autocomplete="off"
                                                                    onkeyup="discountCalculation(this.value)"
                                                                    id="disCount" style="text-align: right"
                                                                    name="discount" value="" class="form-control"
                                                                    placeholder="0.00"
                                                                    oninput="this.value = this.value.replace(/[^0-9.]/g, ''); this.value = this.value.replace(/(\..*)\./g, '$1');" />
                                                                <select id="discountType" class="form-control"
                                                                    onchange="discountCalculation(document.getElementById('disCount').value)">
                                                                    <option value="flat">
                                                                        Flat
                                                                    </option>
                                                                    <option value="percentage">
                                                                        Percentage
                                                                    </option>
                                                                </select>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td nowrap align="right">
                                                            <strong>Carrying Cost (
                                                                + )
                                                            </strong>
                                                        </td>
                                                        <td><input type="text" autocomplete="off"
                                                                onkeyup="carrying_cost_Calculation(this.value)"
                                                                id="carrying_cost" style="text-align: right"
                                                                name="carrying_cost" class="form-control"
                                                                placeholder="0.00"
                                                                oninput="this.value = this.value.replace(/[^0-9.]/g, ''); this.value = this.value.replace(/(\..*)\./g, '$1');" />
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td nowrap align="right">
                                                            <strong>Labor bill ( + )
                                                            </strong>
                                                        </td>
                                                        <td><input type="text" autocomplete="off"
                                                                onkeyup="labor_bill_Calculation(this.value)"
                                                                id="labor_bill" style="text-align: right"
                                                                name="labor_bill" class="form-control" placeholder="0.00"
                                                                oninput="this.value = this.value.replace(/[^0-9.]/g, ''); this.value = this.value.replace(/(\..*)\./g, '$1');" />
                                                        </td>
                                                    </tr>
                                                    <tr id="netTotal">
                                                        <td nowrap align="right">
                                                            <strong>Net
                                                                Total</strong>
                                                        </td>
                                                        <td align="right"><strong id="ntotal"
                                                                class="grandtotal"></strong>
                                                        </td>
                                                    </tr>
                                                    <tr id="account_id" class="d-none">
                                                        <td nowrap align="right">
                                                            <strong>Account <span style="color:red;">
                                                                    *
                                                                </span></strong>
                                                        </td>
                                                        <td>
                                                            <select class="form-control  select2" name="account_id"
                                                                require>
                                                                <option selected disabled>--
                                                                    Select a Account
                                                                    --</option>
                                                                <x-account :setAccounts="$account" />

                                                            </select>
                                                        </td>
                                                    </tr>

                                                    <tr class="partisals d-none">
                                                        <td nowrap align="right">
                                                            <strong>Payment ( -
                                                                )<span style="color:red;">
                                                                    *
                                                                </span></strong>
                                                        </td>
                                                        <td><input type="text" id="payment"
                                                                onkeyup="paymentCalculation(this.value)"
                                                                style="text-align: right" name="partialPayment"
                                                                value="" readonly class="form-control"
                                                                autocomplete="off" placeholder="0.00"
                                                                oninput="this.value = this.value.replace(/[^0-9.]/g, ''); this.value = this.value.replace(/(\..*)\./g, '$1');" />
                                                        </td>
                                                    </tr>

                                                    <tr>
                                                        <td nowrap align="right">
                                                            <strong>Total
                                                                Due</strong>
                                                        </td>
                                                        <td align="right"><strong id="totalDue"
                                                                class="grandtotal finalDue"></strong>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <div class="clearfix"></div>
                                <div class="clearfix form-actions float-right">
                                    <div class="col-md-offset-1 col-md-10">
                                        <button class="btn btn-info float-right" id="subMitButton" type="submit">
                                            Save
                                        </button>
                                        &nbsp; &nbsp; &nbsp;
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- End Modified: 2026-09-01 -->

                    </form>
                </div>
            </div>
        </div>
        <!-- /.col-->
    </div>

    <div class="modal fade" id="addCustomerModel" tabindex="-1" role="dialog" aria-labelledby="addCustomerModelLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addCustomerModelLabel">Add Customer</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" id="addCustomerFOrm" action="{{ route('sale.sale.quiceAddCustomer') }}">
                    @csrf
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 col-12">
                                <div class="form-group">
                                    <label for="validationCustom01">Company Name *:</label>
                                    <input type="text" name="co_name" class="form-control" id="validationCustom01"
                                        placeholder="Company Name" value="{{ old('co_name') }}">
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
                                <div class="form-group">
                                    <label for="validationCustom01">Customer Group Name *:</label>
                                    <select name="customergroup_id" class="form-control select2">
                                        <option value="0">Not Applicable</option>
                                        @foreach ($customerGroup as $data)
                                            <option value="{{ $data->id }}">{{ $data->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
                                <div class="form-group">
                                    <label for="validationCustom01">Contact Person:</label>
                                    <input type="text" name="name" class="form-control" id="validationCustom01"
                                        placeholder="Contact Person" value="{{ old('name') }}">
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
                                <div class="form-group">
                                    <label for="validationCustom02">E-mail:</label>
                                    <input type="text" name="email" class="form-control" id="validationCustom02"
                                        placeholder="E-mail" value="{{ old('email') }}" required>
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
                                <div class="form-group">
                                    <label for="validationCustom01">Phone:</label>
                                    <input type="text" name="phone" class="form-control" id="validationCustom01"
                                        placeholder="Phone" value="{{ old('phone') }}" required>
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
                                <div class="form-group">
                                    <label for="validationCustom02">Address:</label>
                                    <input name="address" class="form-control" id="validationCustom02"
                                        placeholder="Address" value="{{ old('address') }}" required>
                                </div>
                            </div>
                            <div class="col-md-6 col-12">
                                <div class="form-group">
                                    <label for="validationCustom07">Bin:</label>
                                    <input name="bin" class="form-control" id="validationCustom07" placeholder="Bin"
                                        value="{{ old('bin') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Customer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <script type="text/javascript">
        // ===================== NEW: Header lock / validation =====================
        // Branch, Warehouse, Ledger, Sales Representative:
        //  - must be selected before adding an item
        //  - locked while at least one item row exists
        //  - unlocked again when all item rows are removed
        const HEADER_LOCK_FIELDS = '#branch_id, #warehouse_id, #ledger_id, #sales_person_id';
        const ADDED_ROWS = '#show_item tbody tr[class^="new_item"]';

        function lockHeaderFields() {
            $(HEADER_LOCK_FIELDS).prop('disabled', true);
            $('button[data-target="#addCustomerModel"]').prop('disabled', true);
        }

        function unlockHeaderFields() {
            $(HEADER_LOCK_FIELDS).prop('disabled', false);
            $('button[data-target="#addCustomerModel"]').prop('disabled', false);
        }

        function toggleHeaderLock() {
            if ($(ADDED_ROWS).length > 0) {
                lockHeaderFields();
            } else {
                unlockHeaderFields();
            }
        }

        function validateHeaderFields() {
            const checks = [
                ['#branch_id', 'Please select a Branch.'],
                ['#warehouse_id', 'Please select a Warehouse.'],
                ['#ledger_id', 'Please select a Ledger.'],
                ['#sales_person_id', 'Please select a Sales Representative.'],
            ];
            for (const [selector, message] of checks) {
                if (!$(selector).val()) {
                    alertMessage.error(message);
                    return false;
                }
            }
            return true;
        }



        $(document).on('submit', '#saleForm', function(e) {
            if (!validateHeaderFields()) {
                e.preventDefault();
                setTimeout(function() {
                    $('#subMitButton').prop('disabled', false);
                }, 50);
                return false;
            }
            if ($(ADDED_ROWS).length === 0) {
                e.preventDefault();
                alertMessage.error('Please add at least one item.');
                setTimeout(function() {
                    $('#subMitButton').prop('disabled', false);
                }, 50);
                return false;
            }
            unlockHeaderFields();
        });
        // ===================== END NEW =====================

        function initSaleSelect2() {

            $('.select2').each(function() {
                let $select = $(this);
                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }
                let $modal = $select.closest('.modal');
                let options = {
                    width: '100%',
                    dropdownAutoWidth: false
                };

                if ($modal.length) {
                    options.dropdownParent = $modal;
                }
                $select.select2(options);
            });
        }


        $(document).ready(function() {
            initSaleSelect2();
            // Supplier  Create 
            $('#addCustomerFOrm').on('submit', function(e) {
                e.preventDefault();
                const formData = $(this).serialize();
                $.ajax({
                    url: $(this).attr('action'),
                    method: 'POST',
                    data: formData,
                    success: function(response) {
                        if (response.success) {
                            $('#addCustomerModel').modal('hide');
                            $('select[name="ledger_id"]').append(
                                `<option value="${response.accounts.id}" selected>${response.accounts.account_name}</option>`
                            );
                        } else {
                            alert('Error adding Unit');
                        }
                    },
                    error: function(error) {
                        alert('An error occurred');
                    }
                });
                $("button[type='submit']").prop('disabled', false);
            });
        });

        $(document).ready(function() {
            $('#cty_size, #qty').on('input', function() {
                let ctyval = $('#cty_size').val();
                let qty = $('#qty').val();
                let gas_qty = ctyval * qty;
                $('#gas_qty').val(gas_qty);
            })

            var findqtyamount = function() {
                var ttlqty = 0;
                $.each($('.ttlqty'), function() {
                    qty = $(this).val();
                    qty = Number(qty);
                    ttlqty += qty;
                });
                $('.ttlqty').text(parseFloat(ttlqty).toFixed(2));

                var ttlvat = 0;
                $.each($('.ttlvatamount'), function() {
                    ttlvat += Number($(this).val()) || 0;
                });
                $('.ttlvat').text(parseFloat(ttlvat).toFixed(2));
            };

            var findunitamount = function() {
                var ttlunitprice = 0;
                $.each($('.ttlunitprice'), function() {
                    unitprice = $(this).val();
                    unitprice = Number(unitprice);
                    ttlunitprice += unitprice;
                });
                $('.ttlunitprice').text(parseFloat(ttlunitprice).toFixed(2));
            };

            var findgrandtottal = function() {
                var grandtotal = 0;
                $.each($('.grandtotal'), function() {
                    total = $(this).val();
                    total = Number(total);
                    grandtotal += total;
                });
                $('.grandtotal').text(parseFloat(grandtotal).toFixed(2));
                var paymentType = $('input[name="payment_type"]:checked').val();
                if (paymentType == "Cash") {
                    $('#payment').val(parseFloat(grandtotal).toFixed(2));
                    paymentCalculation(parseFloat(grandtotal));
                }
            };


            $("#add_item").click(function() {

                // NEW: Branch / Warehouse / Ledger / Sales Rep must be selected first
                if (!validateHeaderFields()) {
                    return false;
                }

                // start check duplicate product  
                /*
                        let seaschproduct = $('#productID option:selected')[0].getAttribute("value");
                        let tbody = $('tbody').find(".new_item" + seaschproduct).length;
                        let tbody2 = $('tbody').find("new_item" + seaschproduct);
                        console.log(tbody);

                        var purchasetypeval = $('.purchasetype').find('option:selected').val();
                        var purchasetypetext = $('.purchasetype').find('option:selected').text();

                        if (purchasetypeval == '' || purchasetypeval == null) {
                            alertMessage.error("Please Select Type.");
                            return false;
                        }

                        if (tbody > 0) {
                            alertMessage.error('This product already exist');
                            return;
                        }

                */

                let seaschproduct = $('#productID option:selected')[0].getAttribute("value");

                var purchasetypeval = $('.purchasetype').find('option:selected').val();
                var purchasetypetext = $('.purchasetype').find('option:selected').text();

                if (purchasetypeval == '' || purchasetypeval == null) {
                    alertMessage.error("Please Select Type.");
                    return false;
                }

                // duplicate check: product + type (local থাকলে imported যোগ করা যাবে)
                let tbody = $('tbody').find(".new_item" + seaschproduct + "_" + purchasetypeval).length;

                if (tbody > 0) {
                    alertMessage.error('This product already exist with this type');
                    return;
                }


                // end check duplicate product

                // var supid = $('.supid').val();
                var catId = $('.catName').val();
                var catName = $(".catName").find('option:selected').attr('catName');


                var proId = $('.proName').val();
                var proName = $(".proName").find('option:selected').attr('proName');

                var unit = $('.unit').val();
                var qty = $('.qty').val();
                var vat = parseFloat($('#vat').val()) || 0;

                var patmentType = $('input[name="payment_type"]:checked').val();
                var customer_id = $('#customer_id').val();

                var unitprice = $('.unitprice').val();

                var total = $('.total').val();
                var vatamount = ((parseFloat(qty) || 0) * (parseFloat(unitprice) || 0) * (vat / 100))
                    .toFixed(2);

                if (catId == '' || catId == null) {
                    alertMessage.error("Category can't be empty.");
                    return false;
                }
                if (proId == '' || proId == null) {
                    alertMessage.error("Product can't be empty.");

                    return false;
                }

                if (unitprice == '' || unitprice == null || parseFloat(unitprice) <= 0) {
                    alertMessage.error("Unit price can't be empty or zero.");
                    return false;
                }


                if (qty == '' || qty == null || qty == 0) {
                    alertMessage.error("Quantity can't be empty or zero.");

                    return false;
                } else {

                    if (customer_id === null) {
                        alertMessage.error("Please select a Customer.");
                        return false;
                    }

                    if (patmentType === undefined) {
                        alertMessage.error("Please select Payment Type.");
                        return false;
                    }


                    $("#show_item tbody").append('<tr class="new_item' + proId + "_" + purchasetypeval +
                        '">' +
                        '<td style="padding-left:15px;">' +
                        catName +
                        '<input type="hidden" name="catName[]" value="' +
                        catId +
                        '"></td>' +
                        '<td align="right">' +
                        proName +
                        '<input type="hidden" class="add_quantity" name="proName[]" value="' +
                        proId +
                        '"></td>' +
                        '<td align="right">' +
                        purchasetypetext +
                        '<input type="hidden" class="add_quantity" name="purchasetype[]" value="' +
                        purchasetypeval +
                        '"></td>' +
                        '<td align="right">' + qty +
                        '<input type="hidden" class="ttlqty" name="qty[]" value="' + qty +
                        '"></td>' +
                        '<td align="right">' + vat +
                        '<input type="hidden" name="vat[]" value="' + vat +
                        '">' +
                        '<input type="hidden" class="ttlvatamount" value="' + vatamount +
                        '"></td>' +
                        '<td align="right">' +
                        unitprice +
                        '<input type="hidden" class="ttlunitprice unitparice" name="unitprice[]" value="' +
                        unitprice +
                        '"></td>' +
                        '<td align="right">' +
                        total +
                        '<input type="hidden" class="grandtotal" name="total[]" value="' +
                        total +
                        '"></td>' +
                        '<td><a del_id="' + proId + '_' + purchasetypeval +
                        '" class="delete_item btn form-control btn-danger" href="javascript:;" title=""><i class="fa fa-times"></i></a></td></tr>'
                    );
                }

                $(".catName").val(null).trigger("change");
                $(".proName").val(null).trigger("change");
                $("#currentStock").val("");
                $("#qty").val("");
                $("#cty_size").val("");
                $("#gas_qty").val("");
                $(".unitprice").val("");
                $(".ttlamount").val("");


                findqtyamount();
                findunitamount();
                findgrandtottal();
                checkDepositAndCreditBalance();

                // NEW: lock header fields once an item exists
                toggleHeaderLock();
            });

            $('#branch_id').on('change', function() {
                $(".catName").val(null).trigger("change");
                $(".proName").val(null).trigger("change");
            })

            $(document).on('click', '.delete_item', function() {
                let deleteitem = () => {
                    var id = $(this).attr("del_id");
                    $('.new_item' + id).remove();
                    findqtyamount();
                    findunitamount();
                    findgrandtottal();
                    checkDepositAndCreditBalance();

                    // NEW: unlock header fields when no item is left
                    toggleHeaderLock();
                }

                alertMessage.confirm('You want to remove this', deleteitem);

            });
        });

        function getWarehousesByBranch(branch_id) {
            if (!branch_id) return;

            $.ajax({
                url: "{{ route('inventorySetup.getWarehousesByBranch') }}",
                type: "GET",
                dataType: 'json',
                cache: false,
                data: {
                    "_token": "{{ csrf_token() }}",
                    branch_id: branch_id
                },
                success: function(response) {
                    let $warehouseSelect = $('#warehouse_id');

                    $warehouseSelect.select2('destroy');

                    $warehouseSelect.empty().append(
                        '<option selected disabled value="">--Select Warehouse--</option>');

                    if (response.data.length > 0) {
                        $.each(response.data, function(index, item) {
                            $warehouseSelect.append(
                                `<option value="${item.id}">${item.text}</option>`
                            );
                        });
                    } else {
                        $warehouseSelect.append('<option disabled value="">--No Warehouse Found--</option>');
                    }

                    $('#warehouse_source').val(response.source);

                    // $warehouseSelect.select2();
                    $warehouseSelect.select2({
                        width: '100%',
                        dropdownParent: $warehouseSelect.closest('.modal').length ?
                            $warehouseSelect.closest('.modal') : $(document.body)
                    });
                },
                error: function() {
                    alertMessage.error('Failed to load warehouses for this branch.');
                }
            });
        }

        function checkDepositAndCreditBalance() {

            var paymentType = $("#paymentType").val();

            if (paymentType == '') {
                paymentType = 'Cash';
            }

            console.log(paymentType);
            var customer_currentBalance = $("#customer_currentBalance").val();

            var totalDue = $("#totalDue").text();
            var expireDatas = $("#expireData").val();


            var todaysDate = new Date().toISOString().slice(0, 10);

            if (expireDatas == '') {
                expireDatas = todaysDate;
            }
            var btn = document.getElementById('subMitButton');
            if ((paymentType == 'Deposit') && (parseFloat(customer_currentBalance) < parseFloat(totalDue))) {
                console.log('1');
                btn.disabled = true;
            } else if (paymentType == 'Cash') {
                console.log('3');
                btn.disabled = false;
            } else {
                console.log('4');
                btn.disabled = false;
            }

        }

        $(document).on('shown.bs.modal', '.modal', function() {

            let $modal = $(this);

            $modal.find('.select2').each(function() {

                let $select = $(this);

                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }

                $select.select2({
                    width: '100%',
                    dropdownAutoWidth: false,
                    dropdownParent: $modal
                });

            });

        });
    </script>


    <script>
        function gamount() {
            var gtoal = parseFloat(document.getElementById("gtoal").innerText);
            var carrying_cost = parseFloat($("#carrying_cost").val());
            var discount = parseFloat($("#disCount").val());
            var labor_bill = parseFloat($("#labor_bill").val());

            return ((gtoal || 0) + (carrying_cost || 0) + (labor_bill || 0)) - (discount || 0);
        }

        function discountCalculation(amount) {
            var gtoal = parseFloat(document.getElementById("gtoal").innerText);
            var discountType = document.getElementById("discountType").value;
            var discount = parseFloat(amount) || 0;

            if (discountType === "percentage") {
                if (discount > 100) {
                    alertMessage.error("Percentage discount cannot exceed 100%");
                    $('#disCount').val('');
                    $('#ntotal').text(gtoal.toFixed(2));
                    $('#totalDue').text(gtoal.toFixed(2));
                    return;
                }
                discount = (gtoal * discount) / 100;
            }

            if (discount > gtoal) {
                alertMessage.error("Discount cannot be greater than the total amount");
                $('#disCount').val('');
                $('#ntotal').text(gtoal.toFixed(2));
                $('#totalDue').text(gtoal.toFixed(2));
                return;
            }

            var carrying_cost = parseFloat($("#carrying_cost").val()) || 0;
            var afterDiscount = gtoal - discount + carrying_cost;

            $('#ntotal').text(afterDiscount.toFixed(2));
            $('#totalDue').text(afterDiscount.toFixed(2));

            var paymentType = $('input[name="payment_type"]:checked').val();
            if (paymentType === "Cash") {
                $('#payment').val(afterDiscount.toFixed(2));
                paymentCalculation(afterDiscount);
            }
        }

        function carrying_cost_Calculation(amount) {

            var gtoal = document.getElementById("gtoal").innerText;
            var discount = $("#disCount").val();
            var afterCarryingCost = gamount();
            $('#ntotal').text(parseFloat(afterCarryingCost).toFixed(2));
            $('#totalDue').text(parseFloat(afterCarryingCost).toFixed(2));

        }

        function labor_bill_Calculation(amount) {
            var gtoal = document.getElementById("gtoal").innerText;
            var afterLaborBill = gamount();
            $('#ntotal').text(parseFloat(afterLaborBill).toFixed(2));
            $('#totalDue').text(parseFloat(afterLaborBill).toFixed(2));
        }

        function paymentCalculation(payamount) {
            var ntotal = document.getElementById("ntotal").innerText;
            var totalDue = ntotal - payamount;
            $('.finalDue').text(parseFloat(totalDue).toFixed(2));
        }

        function qtyPriceCal() {
            var qty = $('#qty').val();
            var unitpice = $('#unitpice').val();
            var vat = parseFloat($('#vat').val()) || 0;
            var currentStock = $('#currentStock').val();
            if (parseFloat(qty) > currentStock) {
                $('.ttlamount').val('');
                $('#qty').val('');
                alertMessage.error('The desired product stock is not available.');
            } else {
                var totalWithoutVAT = unitpice * qty;
                var vatAmount = (vat > 0) ? (vat / 100) * totalWithoutVAT : 0;
                var totalWithVAT = totalWithoutVAT + vatAmount;
                var ttlqtys = document.getElementById('total').value = totalWithVAT.toFixed(2);
            }
        }

        function getProductList(cat_id) {
            var branch_id = $('#branch_id').val();

            if (branch_id == null) {
                alertMessage.error('Branch Are not selected');
                return;
            }

            $.ajax({
                "url": "{{ route('sale.sale.getProductListForSale') }}",
                "type": "GET",
                cache: false,
                data: {
                    "_token": "{{ csrf_token() }}",
                    cat_id: cat_id,
                    branch_id: branch_id
                },
                success: function(data) {

                    if ($('#productID').hasClass('select2-hidden-accessible')) {
                        $('#productID').select2('destroy');
                    }

                    $('#productID').empty().append(data);


                    // $('#productID').select2({
                    //     matcher: function(params, data) {
                    //         if ($.trim(params.term) === '') {
                    //             return data;
                    //         }
                    //         if (typeof data.text === 'undefined' || !data.id) {
                    //             return null;
                    //         }

                    //         let term = params.term.toLowerCase().trim();
                    //         let code = ($(data.element).attr('procode') || '').toLowerCase();
                    //         let name = ($(data.element).attr('proname') || data.text || '')
                    //             .toLowerCase();
                    //         let numericCode = code.replace(/[^0-9]/g, '');
                    //         let numericTerm = term.replace(/[^0-9]/g, '');

                    //         if (
                    //             code.includes(term) ||
                    //             name.includes(term) ||
                    //             (numericTerm !== '' && numericCode.includes(numericTerm))
                    //         ) {
                    //             return data;
                    //         }
                    //         return null;
                    //     }
                    // });

                    let $productSelect = $('#productID');

                    let productSelectOptions = {
                        width: '100%',
                        dropdownAutoWidth: false,

                        matcher: function(params, data) {

                            if ($.trim(params.term) === '') {
                                return data;
                            }

                            if (typeof data.text === 'undefined' || !data.id) {
                                return null;
                            }

                            let term = params.term.toLowerCase().trim();
                            let code = ($(data.element).attr('procode') || '').toLowerCase();
                            let name = ($(data.element).attr('proname') || data.text || '')
                                .toLowerCase();

                            let numericCode = code.replace(/[^0-9]/g, '');
                            let numericTerm = term.replace(/[^0-9]/g, '');

                            if (
                                code.includes(term) ||
                                name.includes(term) ||
                                (numericTerm !== '' && numericCode.includes(numericTerm))
                            ) {
                                return data;
                            }

                            return null;
                        }
                    };

                    let $modal = $productSelect.closest('.modal');

                    if ($modal.length) {
                        productSelectOptions.dropdownParent = $modal;
                    }

                    $productSelect.select2(productSelectOptions);
                }
            });
        }



        getCustomerBalance('Due')

        function getCustomerBalance(payment_type) {

            var customer_id = $('#customer_id').val();
            if (!customer_id) {
                alertMessage.error('Please Select Customer');
                return
            }
            $("#paymentType").val(payment_type);

            if (payment_type == 'Cash') {
                $('#account_id').show();
                $('#netTotal').show();
                $('.partisals').show();
                calculatetotal();
            } else {
                calculatetotal();
                $('.partisals').css('display', 'none');
                $('#account_id').css('display', 'none');
                $('#netTotal').css('display', 'none');
            }

            $.ajax({
                "url": "{{ route('sale.sale.getCustomerBalance') }}",
                "type": "GET",
                cache: false,
                dataType: "json",
                data: {
                    "_token": "{{ csrf_token() }}",
                    customer_id: customer_id,
                    payment_type: payment_type
                },
                success: function(data) {
                    if (payment_type == 'Cash') {
                        $("#customer_currentBalance").val('');
                    } else {
                        $("#customer_currentBalance").val(data.finalBalance);
                        $("#expireData").val(data.expireData);
                    }

                }
            });
        }

        var calculatetotal = function() {
            var grandtotal = 0;
            $.each($('.grandtotal'), function() {
                total = $(this).val();
                total = Number(total);
                grandtotal += total;
            });

            if (parseFloat(grandtotal) > 0) {
                $('.grandtotal').text(parseFloat(grandtotal).toFixed(2));
                var paymentType = $('input[name="payment_type"]:checked').val();
                if (paymentType == "Cash") {
                    $('#payment').val(parseFloat(grandtotal).toFixed(2));
                    paymentCalculation(parseFloat(grandtotal));
                }
            }
        };

        // function getUnitPrice(v) {

        //     let branch_id = $('#branch_id option:selected').val();
        //     let warehouseId = $('#warehouse_id option:selected').val();
        //     let purchasetype = $('.purchasetype option:selected').val();
        //     let productId = $('#productID option:selected').val();
        //     $.ajax({
        //         "url": "{{ route('sale.sale.saleunitPrice') }}",
        //         "type": "GET",
        //         cache: false,
        //         data: {
        //             "_token": "{{ csrf_token() }}",
        //             'productId': productId,
        //         },
        //         success: function(data) {
        //             console.log(data);
        //             $("#unitpice").val(data.sale_price);
        //             $(".purchaseprice").html("Last PP :" + data.lastPurchasePrice);

        //         }
        //     });

        //     $.ajax({
        //         "url": "{{ route('sale.sale.getProductStock') }}",
        //         "type": "GET",
        //         cache: false,
        //         data: {
        //             "_token": "{{ csrf_token() }}",
        //             productId: productId,
        //             type: purchasetype,
        //             branch_id: branch_id,
        //             warehouseId: warehouseId,

        //         },
        //         success: function(data) {
        //             $("#currentStock").val(data);
        //         }
        //     });
        // }


        function getUnitPrice(v) {

            let productId = $('#productID option:selected').val();

            $.ajax({
                "url": "{{ route('sale.sale.saleunitPrice') }}",
                "type": "GET",
                cache: false,
                data: {
                    "_token": "{{ csrf_token() }}",
                    'productId': productId,
                },
                success: function(data) {
                    console.log(data);
                    $("#unitpice").val(data.sale_price);
                    $(".purchaseprice").html("Last PP :" + data.lastPurchasePrice);

                }
            });


            getProductStockData();
        }

        function getProductStockData() {

            let branch_id = $('#branch_id option:selected').val();
            let warehouseId = $('#warehouse_id option:selected').val();
            let purchasetype = $('.purchasetype option:selected').val();
            let productId = $('#productID option:selected').val();


            if (!productId) {
                return;
            }


            if (!warehouseId) {
                alertMessage.error('Please Select Warehouse first to check stock.');
                $('#currentStock').val('');
                return;
            }

            $.ajax({
                "url": "{{ route('sale.sale.getProductStock') }}",
                "type": "GET",
                cache: false,
                data: {
                    "_token": "{{ csrf_token() }}",
                    productId: productId,
                    type: purchasetype,
                    warehouseId: warehouseId,
                },
                success: function(data) {
                    $("#currentStock").val(data);
                }
            });
        }
    </script>

    {{-- <script>
        $(window).on('load', function() {
            $('#reservationdate1').datetimepicker('destroy');
            $('#reservationdate1').datetimepicker({
                format: 'DD-MM-YYYY',
                collapse: false,
                sideBySide: true,
                useCurrent: false,
                showClose: true
            });
            $('input[name="po_date"]').val(moment().format('DD-MM-YYYY'))
            $('input[name="date"]').val(moment().format('DD-MM-YYYY'));
        });
    </script> --}}
@endsection
