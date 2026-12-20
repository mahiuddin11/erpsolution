@extends('backend.layouts.master')

@section('title')
    Account - {{ $title }}
@endsection

@section('styles')
    <style>
        .bootstrap-switch-large {
            width: 200px;
        }

        .card.card-default {
            background: #d7b082;
        }

        #show_item {
            min-width: 760px;
        }

        #main-table .acct-cell {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        #main-table .acct-cell .acct-name {
            white-space: nowrap;
            font-weight: 600;
        }
    </style>
@endsection

@section('navbar-content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        Settings </h1>
                </div><!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                        @if (helper::roleAccess('settings.credit.voucher.index'))
                            <li class="breadcrumb-item"><a href="{{ route('settings.credit.voucher.index') }}">Receive
                                    Voucher
                                    List</a>
                            </li>
                        @endif
                        <li class="breadcrumb-item active"><span>Edit Receive Voucher</span></li>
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
                    <h3 class="card-title">Receive Voucher List</h3>
                    <div class="card-tools">
                        @if (helper::roleAccess('settings.credit.voucher.create'))
                            <a class="btn btn-default" href="{{ route('settings.credit.voucher.create') }}"><i
                                    class="fas fa-plus"></i>
                                Add New</a>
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
                <form class="needs-validation" id="getform" method="POST"
                    action="{{ route('settings.credit.voucher.update', $editInfo->id) }}">
                    @csrf
                    <div class="card-body">
                        <div class="form-row">
                            <div class="col-md-4 mb-3">
                                <label>Invoice Number :</label>
                                <input class="bg-green form-control" readonly=""
                                    style="padding: 5px; font-weight : bold; width: 100%"
                                    value="{{ $editInfo->voucher_no }} ">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Date:</label>
                                <div class="input-group date" id="reservationdate" data-target-input="nearest">
                                    <input type="text" id="date" name="date" data-toggle="datetimepicker"
                                        value="{{ $editInfo->date }}" class="form-control datetimepicker-input"
                                        data-target="#reservationdate" />
                                    <div class="input-group-append" data-target="#reservationdate"
                                        data-toggle="datetimepicker">
                                        <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                    </div>
                                </div>
                                <span class=" error text-red text-bold"></span>
                            </div>

                        </div>
                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="show_item">
                                <thead>
                                    <tr>
                                        <th colspan="8">Receive Voucher</th>
                                    </tr>
                                    <tr>
                                        <td width="50%"><strong>Account Name </strong></td>
                                        <td width="10%"><strong>Invoice</strong></td>
                                        <td width="15%"><strong>Credit</strong></td>
                                        <td width="15%"><strong>Debit</strong></td>
                                        <td width="10%"><strong>Action</strong></td>
                                    </tr>
                                </thead>
                                <tbody id="main-table">
                                    <tr>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 5px;">
                                                <select style="flex: 1 1 auto; min-width: 0;" class="form-control select2"
                                                    id="account_id">
                                                    <x-account :setAccounts="$accounts" />
                                                </select>
                                                <span class=" error text-red text-bold"></span>
                                                <select name="type" style="flex: 0 0 70px;">
                                                    <option value="CR">CR</option>
                                                    <option value="DR">DR</option>
                                                </select>
                                            </div>
                                        </td>
                                        <td id="payment-options-container">
                                            <!-- Payment options will be inserted here if the account is bill-by-bill -->
                                        </td>
                                        <td>
                                            <input type="text" id="credit" class="form-control" placeholder="credit">
                                            <span class=" error text-red text-bold"></span>
                                        </td>
                                        <td>
                                            <input type="text" id="debit" class="form-control" placeholder="Debit">
                                            <span class=" error text-red text-bold"></span>
                                        </td>
                                        <td>
                                            <button class="btn btn-info text-right" id="add_new" type="button"><i
                                                    class="fa fa-plus"></i>
                                            </button>
                                        </td>
                                    </tr>
                                    @foreach ($editInfo->details as $details)
                                        <tr>
                                            <td>
                                                <div class="acct-cell">
                                                    <span class="acct-name">{{ $details->account->account_name }}</span>
                                                    <input type="hidden" value="{{ $details->account_id }}"
                                                        name="account_id[]">

                                                    <select name="cost_center_type[]"
                                                        class="form-control form-control-sm cost_center_type"
                                                        style="width: auto; min-width: 110px;">
                                                        <option value="">Select</option>
                                                        <option value="branch"
                                                            {{ !empty($details->branch_id) ? 'selected' : '' }}>Branch
                                                        </option>
                                                        <option value="project"
                                                            {{ !empty($details->project_id) ? 'selected' : '' }}>Project
                                                        </option>
                                                    </select>

                                                    <div class="{{ empty($details->branch_id) ? 'd-none' : '' }}">
                                                        <select name="branch_id[]"
                                                            class="form-control select2 form-control-sm branch-section"
                                                            style="min-width: 150px;">
                                                            <option value="">Select Branch</option>
                                                            @foreach ($branches as $branch)
                                                                <option value="{{ $branch->id }}"
                                                                    {{ $details->branch_id == $branch->id ? 'selected' : '' }}>
                                                                    {{ $branch->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>

                                                    <div class="{{ empty($details->project_id) ? 'd-none' : '' }}">
                                                        <select name="project_id[]"
                                                            class="form-control select2 form-control-sm project-section"
                                                            style="min-width: 150px;">
                                                            <option value="">Select Project</option>
                                                            @foreach ($projects as $project)
                                                                <option value="{{ $project->id }}"
                                                                    {{ $details->project_id == $project->id ? 'selected' : '' }}>
                                                                    {{ $project->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                {{ $details->payment_invoice }} <input type="hidden" readonly
                                                    value="{{ $details->payment_invoice }}" name="payment_invoice[]">
                                            </td>
                                            <td>
                                                <input class="{{ $details->debit ? 'd-none' : '' }}" type="number"
                                                    value="{{ $details->credit }}" name="credit[]">
                                            </td>
                                            <td>
                                                <input class="{{ $details->credit ? 'd-none' : '' }}" type="number"
                                                    value="{{ $details->debit }}" name="debit[]">
                                            </td>
                                            <td>
                                                <a class="btn btn-danger remove_item" style="white-space: nowrap"
                                                    href="javascript:;" title="Delete Item">
                                                    <i class="fa fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td class="text-right"><strong>Sub-Total(BDT)</strong></td>
                                        <td class="text-right"></td>
                                        <td class="text-right" id="creditTotal"></td>
                                        <td class="text-right" id="debitTotal"></td>
                                        <td class="text-right"></td>
                                    </tr>
                                    <tr>
                                        <td class="text-right"><strong>Due Allocation (Dr - Cr)</strong></td>
                                        <td class="text-right" colspan="2" id="remainingAlloc"></td>
                                        <td class="text-right"></td>
                                        <td class="text-right"></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <div id="selected-bills" class="alert alert-info mt-2" style="display:none;"></div>

                        <div class="col-md-12 mb-3">
                            <label for="validationCustom01">Note :</label>
                            <textarea type="text" id="note" name="note" rows="5" class="form-control" placeholder="Note">{{ $editInfo->note }}</textarea>
                            <span class="error text-red text-bold"></span>
                        </div>
                        <button class="btn btn-info" id="getsubmit" type="submit"><i class="fa fa-save"></i>
                            &nbsp;Save</button>
                        {{-- <a href="{{ route('settings.credit.voucher.approve', $editInfo->id) }}"
                            onclick="return confirm(`Are You Sure!`)"class="btn btn-info"><i class="fa fa-save"></i>
                            &nbsp;Approve</a> --}}
                    </div>
                </form>
            </div>
        </div>
        <!-- /.col-->
    </div>
@endsection

@section('scripts')
    <script>
        // Bills returned by checkBillByBill for the currently selected account
        let currentInvoices = [];

        // How much Cr has already been allocated to a bill inside this form
        // (existing rows + rows added in this edit session).
        function allocatedForInvoice(inv) {
            let total = 0;
            $('#main-table tr').each(function() {
                let rowInv = $(this).find('input[name="payment_invoice[]"]').val();
                if (rowInv && rowInv === inv) {
                    total += Number($(this).find('input[name="credit[]"]').val()) || 0;
                }
            });
            return total;
        }

        // Total Dr added (receipt / Cash in)
        function receiptTotal() {
            let total = 0;
            $('input[name="debit[]"]').each(function() {
                total += Number($(this).val()) || 0;
            });
            return total;
        }

        // Total Cr added (bills)
        function allocatedCr() {
            let total = 0;
            $('input[name="credit[]"]').each(function() {
                total += Number($(this).val()) || 0;
            });
            return total;
        }

        // Receipt left to allocate = Dr - Cr
        function remainingAlloc() {
            return receiptTotal() - allocatedCr();
        }

        function refreshSelectedBills() {
            let items = [];
            $('#main-table tr').each(function() {
                let inv = $(this).find('input[name="payment_invoice[]"]').val();
                let amt = Number($(this).find('input[name="credit[]"]').val()) || 0;
                if (inv && amt > 0) items.push(inv + ': ' + amt.toFixed(2));
            });
            if (!items.length) {
                $('#selected-bills').hide().html('');
                return;
            }
            $('#selected-bills').show().html('<strong>Selected bills:</strong> ' + items.join(' &nbsp;|&nbsp; ') +
                ' &nbsp;—&nbsp; Total Cr: ' + allocatedCr().toFixed(2) + ' / Receipt (Dr): ' + receiptTotal().toFixed(2)
            );
        }

        // Build the invoice dropdown: shows REMAINING Due, hides fully-allocated bills
        function renderInvoiceOptions() {
            if (!currentInvoices.length) {
                $('#payment-options-container').html('');
                return;
            }
            let visible = currentInvoices.filter(function(inv) {
                return allocatedForInvoice(inv.invoice) < parseFloat(inv.amount);
            });
            if (!visible.length) {
                $('#payment-options-container').html('<span class="text-muted">All bills have been allocated.</span>');
                return;
            }
            let options = '<option value="">Select Payment Invoice</option>';
            visible.forEach(function(invoice) {
                let remaining = Math.round((parseFloat(invoice.amount) - allocatedForInvoice(invoice.invoice)) *
                    100) / 100;
                options +=
                    `<option value="${invoice.invoice}" data-amount="${invoice.amount}">${invoice.invoice} (${remaining}) (${invoice.date})</option>`;
            });
            $('#payment-options-container').html(
                `<select class="form-control select2" id="payment_invoice">${options}</select>`);
            $('#payment_invoice').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }

        $(document).on("input", 'input[name="debit[]"],input[name="credit[]"]', function() {
            totalAmount();
        })

        function totalAmount() {
            let creditamount = 0;
            let debitamount = 0;

            $('input[name="credit[]"]').each(function() {
                creditamount += Number($(this).val()) || 0;
            })

            $('input[name="debit[]"]').each(function() {
                debitamount += Number($(this).val()) || 0;
            })

            $("#creditTotal").text(creditamount.toFixed(2));
            $("#debitTotal").text(debitamount.toFixed(2));
            $("#remainingAlloc").text((debitamount - creditamount).toFixed(2));
            refreshSelectedBills();
        }

        $(document).ready(function() {
            totalAmount();

            $(document).on('click', '#getsubmit', function(e) {
                e.preventDefault();
                let creditamount = 0;
                let debitamount = 0;

                $('input[name="credit[]"]').each(function() {
                    creditamount += Number($(this).val()) || 0;
                })

                $('input[name="debit[]"]').each(function() {
                    debitamount += Number($(this).val()) || 0;
                })

                if (creditamount.toFixed(2) != debitamount.toFixed(2)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Amount Not Same',
                        text: 'Credit and Debit Amount Not Same'
                    });
                } else {
                    $('#getform').submit();
                }
            })


            $('#debit').prop('disabled', true);
            $('select[name="type"]').on('change', function() {
                var selectedType = $(this).val();
                if (selectedType === 'DR') {
                    $('#credit').prop('disabled', true).val(''); // Disable credit input and clear value
                    $('#debit').prop('disabled', false); // Enable debit input
                } else if (selectedType === 'CR') {
                    $('#debit').prop('disabled', true).val(''); // Disable debit input and clear value
                    $('#credit').prop('disabled', false); // Enable credit input
                }
            });

            // Bill selected -> auto-fill Credit with the remaining Due (capped by receipt left)
            $(document).on('change', '#payment_invoice', function() {
                let billAmount = parseFloat($(this).find('option:selected').attr('data-amount')) || 0;
                let inv = $(this).val();
                if (!inv || billAmount <= 0) return;

                // A bill is always the Cr side in a Receive Voucher
                $('select[name="type"]').val('CR').trigger('change');

                let effectiveDue = billAmount - allocatedForInvoice(inv);
                if (effectiveDue <= 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Already Allocated',
                        text: 'All invoice has already been allocated.'
                    });
                    $(this).val('');
                    $('#credit').val('');
                    return;
                }
                let fill = effectiveDue;
                if (receiptTotal() > 0) {
                    let remaining = remainingAlloc();
                    if (remaining <= 0) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Fully Allocated',
                            text: 'Full receipt amount has already been allocated.'
                        });
                        $(this).val('');
                        $('#credit').val('');
                        return;
                    }
                    fill = Math.min(effectiveDue, remaining);
                    if (fill < effectiveDue) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Partial Receipt',
                            text: 'Bill due is ' + effectiveDue.toFixed(2) + ' but only ' +
                                remaining.toFixed(2) + ' receipt is left. ' + fill.toFixed(2) +
                                ' will be applied to this invoice.'
                        });
                    }
                }
                $('#credit').val(fill.toFixed(2));
            });

            // Account selected -> fetch its bills
            $('#account_id').change(function() {
                var accountId = $(this).val(); // Get the selected account ID
                $('#payment-options-container').empty();
                currentInvoices = [];
                $('#credit').val('');
                $('#debit').val();

                if (accountId) {
                    $.ajax({
                        url: '{{ route('settings.dabit.voucher.checkBillByBill') }}', // DV route - generic, works for CV too
                        type: 'GET',
                        data: {
                            account_id: accountId
                        },
                        success: function(response) {
                            if (response.bill_by_bill) {
                                currentInvoices = response.payment_invoices || [];
                                renderInvoiceOptions();
                            } else {
                                $('#payment-options-container').html("");
                            }
                        },
                        error: function(xhr) {
                            console.error('Failed to check bill-by-bill flag:', xhr);
                        }
                    });
                }
            });
        });

        $('body').on('click', '#add_new', function() {
            let account_id = $('#account_id option:selected').val();
            let credit = $('#credit').val();
            let debit = $('#debit').val();
            let payment_invoice = $('#payment_invoice option:selected').val() == undefined ? "" : $(
                '#payment_invoice option:selected').val();

            (!account_id ? $('#account_id').closest('td').find('.error').text(`Account Can't Empty`) : $(
                '#account_id').closest('td').find('.error').text(''));

            if (!credit && !debit) {
                $('#credit').closest('td').find('.error').text(`Amount Can't Empty`);
                $('#debit').closest('td').find('.error').text(`Amount Can't Empty`);
                return false;
            } else {
                $('#credit').closest('td').find('.error').text('');
                $('#debit').closest('td').find('.error').text('');
            }

            // Capping: a bill (Cr) cannot exceed the receipt left (Dr - Cr);
            // a receipt (Dr) cannot exceed the bills allocated (Cr - Dr)
            let isCrLine = Number(credit) > 0;
            let isDrLine = Number(debit) > 0;
            if (isCrLine && receiptTotal() > 0) {
                let remaining = remainingAlloc();
                if (remaining <= 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Fully Allocated',
                        text: 'The full receipt amount has already been allocated.'
                    });
                    return false;
                }
                if (Number(credit) > remaining) {
                    credit = remaining.toFixed(2);
                    $('#credit').val(credit);
                    Swal.fire({
                        icon: 'warning',
                        title: 'Partial Receipt',
                        text: 'Partial receipt will be applied to this invoice: ' + credit +
                            ' — this is the remaining amount.'
                    });
                }
            }
            if (isDrLine && allocatedCr() > 0) {
                let remainingDr = allocatedCr() - receiptTotal();
                if (remainingDr <= 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Fully Allocated',
                        text: 'The full credit amount has already been allocated.'
                    });
                    return false;
                }
                if (Number(debit) > remainingDr) {
                    debit = remainingDr.toFixed(2);
                    $('#debit').val(debit);
                    Swal.fire({
                        icon: 'warning',
                        title: 'Amount Adjusted',
                        text: 'Debit amount has been adjusted to match the Credit: ' + debit +
                            ' — this is the remaining amount.'
                    });
                }
            }

            let html = `<tr>

   <td>

    <div class="acct-cell">
  <span class="acct-name">${$('#account_id option:selected').text()}</span>
  <input type="hidden" value="${account_id}" name="account_id[]">

  <select name="cost_center_type[]" class="form-control form-control-sm cost_center_type" style="width: auto; min-width: 110px;">
    <option value="">Select</option>
    <option value="branch">Branch</option>
    <option value="project">Project</option>
  </select>
  <span class="error text-red text-bold cost-center-error"></span>

  <div class="d-none">
    <select name="branch_id[]" class="form-control select2 form-control-sm branch-section " style="min-width: 150px;">
      <option value="">Select Branch</option>
      @foreach ($branches as $branch)
        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
      @endforeach
    </select>
  </div>

  <div class="d-none">
    <select name="project_id[]" class="form-control select2 form-control-sm project-section " style="min-width: 150px;">
      <option value="">Select Project</option>
      @foreach ($projects as $project)
        <option value="{{ $project->id }}">{{ $project->name }}</option>
      @endforeach
    </select>
  </div>
</div>

   </td>
      <td>
 <input type="hidden" readonly value="${payment_invoice}" name="payment_invoice[]"> ${payment_invoice}
   </td>
   <td>
    <input class="${!credit ? 'd-none':''}" type="number" value="${credit}" name="credit[]">
   </td>
   <td >
       <input class="${!debit ? 'd-none':''}" type="number" value="${debit}" name="debit[]">
   </td>

   <td>
       <a class="btn btn-danger remove_item" style="white-space: nowrap" href="javascript:;" title="Delete Item">
           <i class="fa fa-trash"></i>
       </a>
   </td>
</tr>`;
            $('#main-table').append(html);
            $('.select2').select2({
                theme: 'bootstrap4', // Optional, depends on your theme
                width: '100%'
            });
            $('#credit').val('');
            $('#debit').val('');
            totalAmount();
            if (Number(credit) > 0) {
                // Bill (Cr) added: keep the account so another bill of the same customer can be added
                renderInvoiceOptions();
            } else {
                // Receipt (Dr) added: reset the account for the next one
                $('#account_id').select2().val(null);
                $('#payment-options-container').html('');
                currentInvoices = [];
            }
        })

        $(document).on('click', '.remove_item', function() {
            let row = $(this).closest('tr');
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    row.remove();
                    totalAmount();
                    renderInvoiceOptions();
                    if (!currentInvoices.length && $('#account_id').val()) {
                        $('#account_id').trigger('change');
                    }
                }
            });
        })

        $('#main-table').on('change', '.cost_center_type', function() {
            let type = $(this).val();
            let row = $(this).closest('td');

            if (type === 'branch') {
                row.find('.branch-section').closest("div").removeClass('d-none').prop('disabled', false);
                row.find('.project-section').closest("div").addClass('d-none').prop('disabled', true);
            } else if (type === 'project') {
                row.find('.project-section').closest("div").removeClass('d-none').prop('disabled', false);
                row.find('.branch-section').closest("div").addClass('d-none').prop('disabled', true);
            } else {
                row.find('.branch-section, .project-section').addClass('d-none').prop('disabled', true);
            }
        });
    </script>
@endsection
