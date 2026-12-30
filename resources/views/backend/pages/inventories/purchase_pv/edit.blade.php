@extends('backend.layouts.master')

@section('title')
    Inventory - {{ $title }}
@endsection
@section('navbar-content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"> Inventory </h1>
                </div><!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                        @if (helper::roleAccess('inventorySetup.purchase.index'))
                            <li class="breadcrumb-item"><a href="{{ route('inventorySetup.purchase.index') }}">Purchase
                                    List</a>
                            </li>
                        @endif
                        <li class="breadcrumb-item active"><span>Edit Purchase pv</span></li>
                    </ol>
                </div><!-- /.col -->
            </div><!-- /.row -->
        </div><!-- /.container-fluid -->
    </div>
@endsection

@section('admin-content')

    @php

        $fmt = function ($n) {
            $s = number_format((float) $n, 6, '.', ''); // শুধু floating-point noise ঠিক রাখার জন্য
            return substr($s, 0, strpos($s, '.') + 3);
        };

        $fmt6 = function ($n) {
            return rtrim(rtrim(number_format((float) $n, 6, '.', ''), '0'), '.');
        };
    @endphp

    <div class="row">
        <div class="col-md-12">
            <div class="card card-default">
                <div class="card-header">
                    <h3 class="card-title">Edit</h3>
                    <div class="card-tools">
                        @if (helper::roleAccess('inventorySetup.category.index'))
                            <a class="btn btn-default" href="{{ route('inventorySetup.purchase.index') }}"><i
                                    class="fa fa-list"></i>
                                Purchase List</a>
                        @endif
                        <span id="buttons"></span>

                        <a class="btn btn-tool btn-default" data-card-widget="collapse">
                            <i class="fas fa-minus"></i>
                        </a>
                        <a class="btn btn-tool btn-default" data-card-widget="remove">
                            <i class="fas fa-times"></i>
                        </a>
                    </div>
                </div>
                <!-- /.card-header -->
                <div class="card-body">
                    <form class="needs-validation" method="POST"
                        action="{{ route('inventorySetup.purchase.pvupdate', $editInfo->id) }}" novalidate>
                        @csrf
                        <div class="form-row">
                            <div class="col-md-4 mb-3">
                                <label>Invoice Number :</label>
                                <input class="bg-green form-control" readonly=""
                                    style="padding: 5px; font-weight : bold; width: 100%"
                                    value="{{ $editInfo->invoice_no }} ">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label>Date * :</label>
                                <input type="date" name="date" class="form-control" value="{{ $editInfo->date }}"
                                    placeholder="Date">
                                @error('date')
                                    <span class=" error text-red text-bold">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label>Purchase Order (PO) * :</label>
                                <select class="form-control select2 " id="purreq" name="purchase_order_id">
                                    <option selected disabled value="">--Select PO--</option>


                                    <option selected value="{{ $purchaseOrder->id }}">
                                        {{ $purchaseOrder->invoice_no }}
                                    </option>

                                </select>
                                @error('branch_id')
                                    <span class=" error text-red text-bold">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-md-4 mb-3">
                                <label>Project * :</label>
                                <select class="form-control select2" id="project_id" name="project_id">
                                    <option selected disabled value="">--Select--</option>
                                    <option selected value="{{ $proejct->id }}">
                                        {{ $proejct->projectCode . ' - ' . $proejct->name }}
                                    </option>
                                </select>
                                @error('project_id')
                                    <span class=" error text-red text-bold">{{ $message }}</span>
                                @enderror
                                <input type="hidden" value="{{ $editInfo->branch_id }}" name="old_branch_id">
                            </div>
                            <div class="col-md-4 mb-3 d-none">
                                <label>Supplier * :</label>
                                <select class="form-control select2 supid" id="supplier_id" name="supplier_id">
                                    <option selected disabled value="">--Select Supplier--</option>
                                    @foreach ($supplier as $key => $value)
                                        <option {{ $editInfo->supplier_id == $value->id ? 'selected' : '' }}
                                            value="{{ $value->id }}">
                                            {{ $value->supplierCode . ' - ' . $value->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('supplier_id')
                                    <span class=" error text-red text-bold">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="col-md-4 mb-3 d-none">
                                <div class="form-group">
                                    <label>Payment Type * :</label>
                                    <select class="form-control select2 payment_type" name="payment_type">
                                        <option selected disabled value="">--Payment Type--</option>
                                        <option {{ $editInfo->payment_type == 'cash' ? 'selected' : '' }} value="cash">
                                            Cash
                                        </option>
                                        {{-- <option {{ $editInfo->payment_type == "check" ? 'selected':''}} value="check">Check
                                    </option> --}}
                                        <option {{ $editInfo->payment_type == 'due' ? 'selected' : '' }} value="due">Due
                                        </option>
                                    </select>
                                    @error('payment_type')
                                        <span class=" error text-red text-bold">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="account-section col-md-12">

                                @if ($editInfo->payment_type == 'cash')
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Account</label>
                                                <select name="accounts" class="form-control select2 accounts">
                                                    <option value='' selected disabled>--Select Account--</option>
                                                    @foreach ($accounts as $account)
                                                        <option value="{{ $account->id }}"
                                                            {{ $editInfo->chart_of_account_id == $account->id ? 'selected' : '' }}>
                                                            {{ $account->accountCode }} - {{ $account->account_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Balance</label>
                                                <input name="balance" type="text" class="form-control balance"
                                                    placeholder="Ex:31424" value="{{ $fmt($remainingBalance ?? 0) }}"
                                                    readonly />
                                            </div>
                                        </div>
                                    </div>
                                @elseif($editInfo->payment_type == 'check')
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Account Number</label>
                                                <input name="account_number" type="text" class="form-control"
                                                    placeholder="Ex:1234234"
                                                    value="{{ $editInfo->account_number ?? '' }}" />
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Check Number</label>
                                                <input name="check_number" type="text" class="form-control"
                                                    placeholder="Ex:31424" value="{{ $editInfo->check_number }}" />
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Bank Name</label>
                                                <input name="bank" type="text" class="form-control"
                                                    placeholder="Ex:Bank Of Asia" value="{{ $editInfo->bank }}" />
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Bank Branch Name</label>
                                                <input name="bank_branch" type="text" class="form-control"
                                                    placeholder="Ex:Dhaka" value="{{ $editInfo->bank_branch }}" />
                                            </div>
                                        </div>
                                    </div>
                                @endif

                            </div>

                            <table class="table table-bordered table-hover" id="show_item">

                                <thead>
                                    <tr>
                                        <th colspan="8">Select Product Item</th>
                                    </tr>
                                    <tr>
                                        <td class="text-center"><strong>Category</strong></td>
                                        <td class="text-center"><strong>Product</strong></td>
                                        <td class="text-center"><strong>Type</strong></td>
                                        <td class="text-center"><strong>Quantity</strong></td>
                                        <td class="text-center"><strong>Unit Price</strong></td>
                                        <td class="text-center"><strong>Total</strong></td>
                                        <td class="text-center"><strong>Action</strong></td>
                                    </tr>
                                </thead>
                                <tbody>
                                    {{-- <tr>
                                    <td>
                                        <select onchange="getProductList(this.value)"
                                            class="select2 form-control catName reset" id="form-field-select-3"
                                            data-placeholder="Search Category">
                                            <option disabled selected>---Select Category---</option>
                                            <?php
                                                                            foreach ($category_info as $eachInfo) :
                                                                                ?>
                                            <option catName="{{ $eachInfo->name }}" value="{{ $eachInfo->id }}">
                                                {{ $eachInfo->name }}</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select class="select2 form-control proName reset" id="productID"
                                            data-placeholder="Search Product" onchange="getUnitPrice(this.value)">
                                            <option disabled selected>---Select Product---</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="any" class="form-control text-right qty reset_qty"
                                            placeholder="Qty" min="0">
                                    </td>
                                    <td>
                                        <input type="number" step="any" min="0" id="unitprice"
                                            class="form-control text-right unitprice reset_unitprice"
                                            placeholder="Unit Price">
                                    </td>
                                    <td>
                                        <input type="number" step="any" readonly
                                            class="form-control text-right total reset_total" id="total"
                                            placeholder="Total">
                                    </td>
                                    <td>
                                        <a id="add_item" class="btn btn-info" style="white-space: nowrap"
                                            href="javascript:;" title="Add Item">
                                            <i class="fa fa-plus"></i>
                                            Add Item
                                        </a>
                                    </td>
                                </tr> --}}
                                    @foreach ($editInfo->details as $detail)
                                        <input type="hidden" class="add_quantity" name="oldproName[]"
                                            value="{{ $detail->product->id ?? '' }}">
                                        {{-- oldqty থেকে ttlqty class সরানো হয়েছে, নাহলে footer-এর Qty যোগফলে পুরোনো qty দুইবার যোগ হতো --}}
                                        <input type="hidden" name="oldqty[]" value="{{ $detail->quantity }}">

                                        <tr class="new_item{{ $detail->product->id ?? '' }}">
                                            <td style="padding-left:15px;">
                                                {{ $detail->product->category->name ?? '' }}
                                                <input type="hidden" name="category_nm[]"
                                                    value="{{ $detail->product->category->id ?? '' }}">
                                            </td>
                                            <td class="text-right">
                                                {{ $detail->product->name ?? '' }}
                                                <input type="hidden" class="add_quantity" name="product_nm[]"
                                                    value="{{ $detail->product->id ?? '' }}">
                                            </td>

                                            <td class="text-right">
                                                {{ $detail->purchasetype ?? '' }}
                                                <input type="hidden" class="add_quantity" name="purchasetype[]"
                                                    value="{{ $detail->purchasetype ?? '' }}">
                                            </td>

                                            <input type="hidden" name="supplier_nm[]"
                                                value="{{ $detail->supplier_id ?? '' }}">
                                            <input type="hidden" name="ledger_nm[]"
                                                value="{{ $detail->ledger_id ?? '' }}">
                                            <td class="text-right">
                                                <input type="number" step="any" class="ttlqty qty qnty form-control"
                                                    name="qty[]" value="{{ $fmt($detail->quantity) }}">
                                            </td>
                                            <td class="text-right">
                                                <input type="number" step="any"
                                                    class="ttlunitprice unitprice form-control" name="unitprice[]"
                                                    value="{{ $fmt6($detail->unit_price) }}">
                                            </td>
                                            <td class="text-right">
                                                <input type="number" step="any" class="total form-control"
                                                    name="total[]" value="{{ $fmt($detail->total_price) }}">
                                            </td>
                                            <td>
                                                <a del_id="${proId}" class="delete_item btn form-control btn-danger"
                                                    href="javascript:;">

                                                    <i class="fa fa-times"></i>&nbsp;Remove
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td class="text-right"><strong>Sub-Total(BDT)</strong></td>
                                        <td class="text-right"><strong class=""></strong></td>
                                        <td class="text-right"><strong class=""></strong></td>
                                        <td class="text-right"><strong
                                                class="ttlqty">{{ $fmt($editInfo->quantity ?? 0) }}</strong>
                                        </td>
                                        <td class="text-right"><strong
                                                class="ttlunitprice">{{ $fmt($editInfo->subtotal ?? 0) }}</strong></td>
                                        <td class="text-right"><strong
                                                class="grandtotal">{{ $fmt($editInfo->grand_total ?? 0) }}</strong></td>
                                        <td class="text-right"><strong class=""></strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div class="row mb-2">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label class="col-md-3 control-label no-padding-right" for="form-field-1">
                                        Narration</label>
                                    <div class="input-group">
                                        <textarea cols="100" rows="3" class="form-control" name="narration" placeholder="Narration"
                                            type="text">{{ $editInfo->narration ?? '' }}</textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">

                                <input type="hidden" name="cart_vat" class="input_vat">
                                <input type="hidden" name="input_net_total" class="input_net_total">
                                <input type="hidden" name="cart_due" class="input_due">

                                <table class="table table-bordered table-hover" id="cart_output">
                                    <tr>
                                        <th><span>Total</span></th>

                                        <th class="text-right"><span
                                                class="grandtotal">{{ $fmt($editInfo->grand_total ?? 0) }}</span>
                                        </th>
                                    </tr>
                                    <tr class="d-none">
                                        <th><span>Advance(-)</span></th>
                                        <th class="text-right">
                                            <input type="number" step="any"
                                                value="{{ $fmt($purchaseOrder->advance_payment ?? 0) }}" readonly
                                                class="form-control advance_payment" name="advance_payment"
                                                placeholder="Ex:5">
                                        </th>
                                    </tr>
                                    <tr>
                                        <th><span>Discount(-)</span></th>
                                        <th class="text-right">
                                            <input type="number" step="any"
                                                class="form-control discount input-checker" name="discount"
                                                placeholder="Ex:5"
                                                value="{{ isset($editInfo->discount) ? $fmt($editInfo->discount) : '' }}">
                                            @error('discount')
                                                <span class=" error text-red text-bold">{{ $message }}</span>
                                            @enderror
                                        </th>
                                    </tr>
                                    {{-- <tr>
                                    <th><span>Vat</span></th>
                                    <th class="text-right">
                                        <input type="number" step="any" class="form-control vat input-checker"
                                            name="vat" placeholder="Ex:5" readonly>
                                        @error('vat')
                                        <span class=" error text-red text-bold">{{ $message }}</span>
                                        @enderror
                                    </th>
                                </tr> --}}
                                    <tr>
                                        <th><span>Net Total</span></th>
                                        <th class="text-right"><span
                                                class="cart_net_total">{{ $fmt($editInfo->net_total ?? 0) }}</span></th>
                                    </tr>
                                    <tr id="payamount" class="{{ $editInfo->payment_type == 'due' ? 'd-none' : '' }}">
                                        @php
                                            $advance = $purchaseOrder->advance_payment;
                                            $total = $editInfo->paid_amount - $advance;
                                        @endphp
                                        <th><span>Payment(-) *</span></th>
                                        <th class="text-right">
                                            <input type="number" step="any"
                                                class="form-control paid_amount input-checker" name="paid_amount"
                                                placeholder="Ex:5" value="{{ $fmt(abs($total)) }}">
                                            <div class="payment_amount_error"></div>
                                            @error('paid_amount')
                                                <span class=" error text-red text-bold">{{ $message }}</span>
                                            @enderror
                                        </th>
                                    </tr>
                                    {{-- <tr>
                                    <th><span>Total Due</span></th>
                                    <th class="text-right"><span class="cart_due">{{ $fmt($editInfo->due_amount ?? 0)
                                            }}</span>
                                    </th>
                                </tr> --}}
                                </table>
                                <!-- /.card -->

                                <!-- /.card -->
                            </div>

                        </div>
                        <div class="form-group">
                            <button class="btn btn-info" type="submit" id="submit">
                                <i class="fa fa-save"></i>&nbsp;Save
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <!-- /.card-body -->
            <div class="card-footer">

            </div>
        </div>
    </div>
    <!-- /.col-->
    <script type="text/javascript">
        $(document).ready(function() {
            findgrandtottal();

            // Footer: total quantity (2 decimal, no rounding)
            var findqtyamoun = function() {

                var ttlqty = 0;
                $.each($('input.ttlqty'), function() {
                    ttlqty += number_format($(this).val());
                });
                $('strong.ttlqty').text(fmt2(ttlqty));

            };

            // Footer: unit price sum (2 decimal, no rounding)
            var findunitamount = function() {
                var ttlunitprice = 0;
                $.each($('input.ttlunitprice'), function() {
                    ttlunitprice += number_format($(this).val(), 6);
                });
                $('strong.ttlunitprice').text(fmt4(ttlunitprice));
            };


            function fmt4(number) {
                return number_format(number, 6).toFixed(6);
            }

            // Qty বদলালে total auto
            $(document).on('input', '.qty, .qnty', function() {
                let parent = $(this).parents('tr');
                let qty = number_format($(this).val());
                let unitPrice = number_format(parent.find('.unitprice').val(), 6);
                parent.find('.total').val(fmt2(number_format(unitPrice * qty)));
                findqtyamoun();
                findunitamount();
                findgrandtottal();
            });

            // Unit price বদলালে total auto
            $(document).on('input', '.unitprice', function() {
                let parent = $(this).parents('tr');
                let unitprice = number_format($(this).val(), 6);
                let qty = number_format(parent.find('.qty, .qnty').first().val());
                parent.find('.total').val(fmt2(number_format(unitprice * qty)));
                findqtyamoun();
                findunitamount();
                findgrandtottal();
            });

            // Total লিখলে unit price auto হিসাব হবে
            $(document).on('input', '.total', function() {
                let parent = $(this).parents('tr');
                let total = number_format($(this).val());
                let qty = number_format(parent.find('.qty, .qnty').first().val());
                if (qty > 0) {
                    parent.find('.unitprice').val(fmt4(total / qty));
                }
                findqtyamoun();
                findunitamount();
                findgrandtottal();
            });

            $(document).on('click', '#add_item', function() {

                var parent = $(this).parents('tr');

                var supid = $('.supid').val();
                var catId = $('.catName').val();

                var catName = $(".catName").find('option:selected').attr('catName');

                var proId = $('.proName').val();
                var proName = $(".proName").find('option:selected').attr('proName');

                var qty = number_format(parent.find('.qty').val());

                var unitprice = number_format(parent.find('.unitprice').val());

                // start check duplicate product  
                let seaschproduct = $('#productID option:selected')[0].getAttribute("value");
                let tbody = $('tbody').find(".new_item" + seaschproduct).length;
                let tbody2 = $('tbody').find("new_item" + seaschproduct);

                if (tbody > 0) {
                    alertMessage.error('This product already exist');
                    return;
                }
                // end check duplicate product  


                if (supid == '' || supid == null) {
                    alertMessage.error("Supplier can't be empty.");
                    return false;
                }
                if (catId == '' || catId == null) {
                    alertMessage.error("Category can't be empty.");
                    return false;
                }
                if (proId == '' || proId == null) {
                    alertMessage.error("Product can't be empty.");
                    return false;
                }


                if (qty == '' || qty == null || qty == 0) {
                    alertMessage.error('Quantity cannot be empty');
                    return false;
                } else {
                    var total = number_format(qty * unitprice);

                    var grandtotal = 0;

                    $.each($('.checktotal'), function(index, item) {

                        totaltt = number_format($(item).val());
                        grandtotal += totaltt;
                    });

                    let accountAmountCheck = number_format(total + grandtotal);

                    let paymenttypes = $('.payment_type').val();

                    if (paymenttypes != null) {
                        if (paymenttypes.toLowerCase() == 'cash') {
                            var balance = number_format($('.balance').val());
                            var account = $('.accounts').val();
                            if (account != null) {
                                if (accountAmountCheck >= balance) {
                                    alertMessage.error(
                                        'purchase product amount can not greater than account balance');
                                    return;
                                }
                            } else {
                                alertMessage.error('Please Select Your payment Account');
                                return
                            }
                        } else if (paymenttypes.toLowerCase() == "check") {
                            var accountnum = $('.accountnum').val();
                            var checknum = $('.checknum').val();
                            var banknum = $('.banknum').val();
                            var bankbranchnum = $('.bankbranchnum').val();

                            if ((accountnum == "") || (checknum == "") || (banknum == "") || (
                                    bankbranchnum == "")) {
                                alertMessage.error('Please Enter Your Check Information');
                                return
                            }

                        }
                    } else {
                        alertMessage.error('Please Complete your basic required field');
                        return
                    }


                    const row = `
                    <tr class="new_item${proId}">
                        <td style="padding-left:15px;">${catName}<input type="hidden" name="catName[]" value="${catId}"></td>
                        <td class="text-right">${proName}<input type="hidden" class="add_quantity" name="proName[]" value="${proId}"></td>
                    
                        <td class="text-right">${fmt2(qty)}<input type="hidden" class="ttlqty" name="qty[]" value="${fmt2(qty)}"></td>
                        <td class="text-right">${fmt2(unitprice)}<input type="hidden" class="ttlunitprice" name="unitprice[]" value="${fmt2(unitprice)}">
                        </td>
                        <td class="text-right">${fmt2(total)}
                            <input type="hidden" class="total" name="total[]" value="${fmt2(total)}">
                        </td>
                        <td>
                            <a del_id="${proId}" class="delete_item btn form-control btn-danger" href="javascript:;" title="">
                                <i class="fa fa-times"></i>&nbsp;Remove
                            </a>
                        </td>
                    </tr>
                `;
                    $("#show_item tbody").append(row);
                }

                $('.reset_unitprice').val('');
                $('.reset_qty').val('');
                $('.reset_total').val('');
                $(".reset").val(null).trigger("change");

                findqtyamoun();
                findunitamount();
                findgrandtottal();
            });

            $(document).on('click', '.delete_item', function() {

                let deleteitem = () => {
                    $(this).parents('tr').remove();
                    findqtyamoun();
                    findunitamount();
                    findgrandtottal();
                }

                alertMessage.confirm('You want to remove this', deleteitem);
            });

            // check payment type by joy
            $(document).on('change', '.payment_type', function() {
                const self = $(this);
                const val = self.val();

                if (val == '' || val == null || val == 0) {
                    return false;
                }
                checkTypeAndGetAccountInfo(val);

            });

            // get account balance and show by html
            $(document).on('change', '.accounts', function() {
                // settings.transfer.checkBalance
                const self = $(this);
                const val = self.val();

                if (val == '' || val == null || val == 0) {
                    return false;
                }
                getBalance(val);
            });

            $(document).on('input', '.input-checker', function() {
                // .grandtotal একাধিক জায়গায় আছে (footer + summary), তাই শুধু প্রথমটি নেওয়া হলো
                var grandtotal = Number($('.grandtotal').first().text());

                if (isNaN(grandtotal) || grandtotal < 1) {
                    // lert('Please Add some item first.');
                    alertMessage.error('Please Add some item first.');
                    return false;
                }
                findgrandtottal();

            });

            if ($('.payment_type').val() == '' || $('.payment_type').val() == null) {
                $('#submit').prop('disabled', true);
                $('.paid_amount').prop('readonly', true);
            } else {
                $('.paid_amount').prop('readonly', false);

            }

            $(document).on('change', '.payment_type', function() {

                let payment_type = $(this).val();
                if (payment_type == 'cash' || payment_type == null) {
                    $('#submit').prop('disabled', true);
                    $('.paid_amount').prop('readonly', true);
                    $('#payamount').removeClass('d-none');

                } else {
                    $('#payamount').addClass('d-none');
                    $('.paid_amount').prop('readonly', false);
                }

            });

            $(document).on('keyup', '.paid_amount', function() {
                let paidAmount = number_format($(this).val());
                let balance = number_format($('.balance').val());
                let paymentType = $('.payment_type').val();

                if (paymentType.toLowerCase() == 'cash' && balance < paidAmount) {
                    $('#submit').prop('disabled', true);

                    $('.payment_amount_error').html(
                        '<span class="error text-red text-bold">Payed amount cannot be greater then balance.</span>'
                    );

                } else {
                    $('#submit').prop('disabled', false);
                    $('.payment_amount_error').html('')
                }
            });

        });


        var findgrandtottal = function() {
            var grandtotal = 0;

            $.each($('.total'), function(index, item) {
                grandtotal += number_format($(item).val());
            });
            grandtotal = number_format(grandtotal);

            let findAdvPayment = number_format($('.advance_payment').val());
            let getAdvancepay = number_format(grandtotal - findAdvPayment);
            $('.advPay').text(fmt2(getAdvancepay));

            let discountE = $('.discount');

            // function checkPartyDiscount() {
            //     let parties = new Set();
            //     $('input[name="ledger_nm[]"]').each(function() {
            //         if ($(this).val()) parties.add($(this).val());
            //     });
            //     if (parties.size > 1) {
            //         $('.discount').val(0).prop('readonly', true)
            //             .attr('title',
            //                 'Discount is not allowed for multi-party purchase. Reduce the total price of that party\'s product, unit price will adjust automatically.'
            //             );
            //     } else {
            //         $('.discount').prop('readonly', false).removeAttr('title');
            //     }
            // }
            // checkPartyDiscount();

            function checkPartyDiscount() {
                let parties = new Set();
                $('#show_item tbody tr').each(function() {
                    let name = $(this).find('td:first').text().trim();
                    if (name) parties.add(name);
                });
                if (parties.size > 1) {
                    $('.discount').val(0).prop('readonly', true)
                        .attr('title',
                            'Discount is not allowed for multi-party purchase. Reduce the total price of that party\'s product, unit price will adjust automatically.'
                        );
                } else {
                    $('.discount').prop('readonly', false).removeAttr('title');
                }
            }
            checkPartyDiscount();

            let paidAmountE = $('.paid_amount');

            let vat = 0;
            let discount = number_format(discountE.val());

            let paidAmount = number_format(paidAmountE.val());

            //calculate discount
            let cal_vat = percentageCalculate(grandtotal, vat);


            let cal_grandtotal = grandTotalCalculate(getAdvancepay, discount, cal_vat);

            let cal_due = dueCalculate(cal_grandtotal, paidAmount);

            let cart_net_total = $('.cart_net_total');
            let cart_due = $('.cart_due');

            $('.grandtotal').text(fmt2(grandtotal));
            cart_net_total.text(fmt2(cal_grandtotal));
            cart_due.text(fmt2(cal_due));
            let paid_amount = $('.paid_amount');

            let paymenttypes = ($('.payment_type').val() || '').toLowerCase();
            if (paymenttypes == 'cash' || paymenttypes == 'check') {
                paid_amount.val(fmt2(cal_grandtotal));
            }

            $('.input_vat').val(fmt2(cal_vat));
            $('.input_net_total').val(fmt2(cal_grandtotal));
            $('.input_due').val(fmt2(cal_due));


        };

        function dueCalculate(amount, paid_amount) {
            return number_format(number_format(amount) - number_format(paid_amount));
        }

        function grandTotalCalculate(total, discount = 0, vat = 0, result = 0) {
            result = (total + vat) - discount;
            return number_format(result);

        }

        function percentageCalculate(amount, disc) {
            return number_format(amount * disc * .01);
        }

        /**
         * দশমিকের পর ২ ডিজিট পর্যন্ত কেটে (truncate) Number রিটার্ন করে — কখনো round up/down করে না।
         * toFixed(decimal + 4) শুধু floating-point noise (যেমন 1.15*100 = 114.99999999) ঠিক করার জন্য।
         * উদাহরণ: 10.999 => 10.99, 5.5 => 5.5, 3.456 => 3.45
         */
        function number_format(number, decimal = 2) {
            let n = Number(number);
            if (!isFinite(n)) {
                return 0;
            }
            let factor = Math.pow(10, decimal);
            return Math.round((n + Number.EPSILON) * factor) / factor;
        }

        /**
         * দেখানোর জন্য: সবসময় দশমিকের পর ঠিক ২ ডিজিটের String রিটার্ন করে (round ছাড়া)।
         * উদাহরণ: 100 => "100.00", 5.5 => "5.50", 10.999 => "10.99"
         */
        function fmt2(number) {
            return number_format(number).toFixed(2);
        }

        function getProductList(cat_id) {
            if (cat_id == '' || cat_id == null || cat_id == 0) {
                return false;
            }
            $.ajax({
                "url": "{{ route('inventorySetup.purchase.getProductList') }}",
                "type": "GET",
                cache: false,
                data: {
                    "_token": "{{ csrf_token() }}",
                    cat_id: cat_id
                },
                success: function(data) {
                    $('#productID').select2();
                    $('#productID option').remove();
                    $('#productID').append($(data));
                    $("#productID").trigger("select2:updated");
                }
            });
        }

        function getUnitPrice(productId) {

            if (productId == '' || productId == null || productId == 0) {
                return false;
            }

            $.ajax({
                "url": "{{ route('inventorySetup.purchase.unitPice') }}",
                "type": "GET",
                cache: false,
                data: {
                    "_token": "{{ csrf_token() }}",
                    productId: productId
                },
                success: function(data) {
                    $("#unitprice").val(fmt4(data));
                }
            });
        }

        // 
        function checkTypeAndGetAccountInfo(type) {
            if (type == "cash") {
                $.ajax({
                    "url": "{{ route('inventorySetup.purchase.accounts') }}",
                    "type": "GET",
                    cache: false,
                    data: {
                        "_token": "{{ csrf_token() }}"
                    },
                    success: function(data) {
                        let html = `
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Account</label>
                                <select name="chart_of_account_id" class="form-control select2 accounts">
                                    ${data}
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Balance</label>
                                <input name="balance" type="text" class="form-control balance" placeholder="Ex:31424" readonly />
                            </div>
                        </div>
                    </div>
                    `;
                        $('.account-section').html(html);
                        $('.accounts').select2();
                    }
                });
            } else if (type == "check") {
                let html = `<div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Account Number</label>
                        <input name="account_number" type="text" class="form-control" placeholder="Ex:1234234" />
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Check Number</label>
                        <input name="check_number" type="text" class="form-control" placeholder="Ex:31424" />
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Bank Name</label>
                        <input name="bank" type="text" class="form-control" placeholder="Ex:Bank Of Asia" />
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Bank Branch Name</label>
                        <input name="bank_branch" type="text" class="form-control" placeholder="Ex:Dhaka" />
                    </div>
                </div>
            </div>
            `;
                $('.account-section').html(html);
            } else {
                let html = '';
                $('.account-section').html(html);
            }
        }

        //get balance of selected account
        function getBalance(account_id) {
            $.ajax({
                "url": "{{ route('settings.transfer.checkBalance') }}",
                "type": "GET",
                cache: false,
                data: {
                    account_id: account_id
                },
                success: function(data) {
                    $('.balance').val(fmt2(data));
                }
            });

        }
    </script>

@endsection
