@extends('backend.layouts.master')

@section('title')
    Account - {{ $title }}
@endsection
<style>
    .card.card-default {
        background: cadetblue;
        color: #fff;
    }
</style>
@section('navbar-content')
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0"> Account </h1>
                </div><!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Dashboard</a></li>
                        @if (helper::roleAccess('settings.dabit.voucher.index'))
                            <li class="breadcrumb-item"><a href="{{ route('settings.dabit.voucher.index') }}">Payment Voucher
                                    List</a>
                            </li>
                        @endif
                        <li class="breadcrumb-item active"><span>Add New Payment Voucher</span></li>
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
                    <h3 class="card-title">Add New Payment Voucher</h3>
                    <div class="card-tools">
                        @if (helper::roleAccess('settings.dabit.voucher.index'))
                            <a class="btn btn-default" href="{{ route('settings.dabit.voucher.index') }}"><i
                                    class="fa fa-list"></i>
                                Payment Voucher List</a>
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
                    action="{{ route('settings.dabit.voucher.store') }}" novalidate>
                    @csrf
                    <div class="card-body">
                        <div class="form-row">
                            <div class="col-md-4 mb-3">
                                <label>Invoice Number :</label>
                                <input type="text" name="invoice_no"
                                    style="padding: 5px; font-weight: bold; width: 100%;" class=" form-control"
                                    id="invoice_no" value="{{ $invoice_no }}" oninput="removeSpaces(this)">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Date:</label>
                                <div class="input-group date" id="reservationdate" data-target-input="nearest">
                                    <input type="text" id="date" name="date" data-toggle="datetimepicker"
                                        value="{{ date('Y-m-d') }}" class="form-control datetimepicker-input"
                                        data-target="#reservationdate" />
                                    <div class="input-group-append" data-target="#reservationdate"
                                        data-toggle="datetimepicker">
                                        <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                    </div>
                                </div>
                                <span class=" error text-red text-bold"></span>
                            </div>

                        </div>
                        <div class="row justify-content-center">
                            <div class="col-md-6 mb-3 d-none" id="purchasevoucher">
                                <label for="validationCustom01" class="lebel_name">:</label>
                                <select class="form-control select2 prvoucher">
                                </select>
                                <span class="error text-red text-bold"></span>
                            </div>
                        </div>
                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer">
                        <table class="table table-bordered table-hover" id="show_item">
                            <thead>
                                <tr>
                                    <th colspan="8">Payment Voucher</th>
                                </tr>
                                <tr>
                                    <td width="50%"><strong>Account Name </strong></td>
                                    <td width="10%"><strong>Invoice</strong></td>
                                    <td width="15%"><strong>Debit</strong></td>
                                    <td width="15%"><strong>Credit</strong></td>
                                    <td width="10%"><strong>Action</strong></td>
                                </tr>
                            </thead>
                            <tbody id="main-table">
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center;">
                                            <select style="width: 90%;" class="form-control select2" id="account_id">
                                                <x-account :setAccounts="$accounts" />
                                            </select>
                                            <span class=" error text-red text-bold"></span>
                                            <select name="type" style="width: 10%; margin-left: 5px;">
                                                <option value="DR">DR</option>
                                                <option value="CR">CR</option>
                                            </select>
                                        </div>
                                    </td>
                                    <td id="payment-options-container">
                                        <!-- Payment options will be inserted here if the account is bill-by-bill -->
                                    </td>
                                    <td>
                                        <input type="text" id="debit" class="form-control" placeholder="Debit">
                                        <span class=" error text-red text-bold"></span>
                                    </td>
                                    <td>
                                        <input type="text" id="credit" class="form-control" placeholder="credit">
                                        <span class=" error text-red text-bold"></span>
                                    </td>
                                    <td>
                                        <button class="btn btn-info text-right" id="add_new" type="button"><i
                                                class="fa fa-plus"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td class="text-right"><strong>Sub-Total(BDT)</strong></td>
                                    <td class="text-right"></td>
                                    <td class="text-right" id="debitTotal"></td>
                                    <td class="text-right" id="creditTotal"></td>
                                </tr>
                            </tfoot>
                        </table>
                        <div class="col-md-12 mb-3">
                            <label for="validationCustom01">Note :</label>
                            <textarea type="text" id="note" name="note" rows="5" class="form-control" placeholder="Note"></textarea>
                            <span class="error text-red text-bold"></span>
                        </div>
                        <button class="btn btn-info" id="getsubmit" type="submit"><i class="fa fa-save"></i>
                            &nbsp;Save</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- /.col-->
    </div>
@endsection

@section('scripts')
    <script>
        function removeSpaces(input) {
            input.value = input.value.replace(/\s+/g, '');
        }

        $(document).ready(function() {
            $('form.needs-validation').on('keypress', 'input', function(e) {
                if (e.which === 13) {
                    e.preventDefault();
                    var $next = $('[tabindex="' + (this.tabIndex + 1) + '"]');
                    if ($next.length) {
                        $next.focus();
                    } else {
                        $(':input').eq($(':input').index(this) + 1).focus();
                    }
                }
            });

            $('form.needs-validation').on('change', 'select', function() {
                var $next = $('[tabindex="' + (this.tabIndex + 1) + '"]');
                if ($next.length) {
                    $next.focus();
                } else {
                    $(':input').eq($(':input').index(this) + 1).focus();
                }
            });


            $('form.needs-validation').on('keydown', 'input, select', function(e) {
                if (e.which === 39) { // Right arrow key
                    e.preventDefault();
                    var $next = $('[tabindex="' + (this.tabIndex + 1) + '"]');
                    if ($next.length) {
                        $next.focus();
                    } else {
                        $(':input').eq($(':input').index(this) + 1).focus();
                    }
                } else if (e.which === 37) { // Left arrow key
                    e.preventDefault();
                    var $prev = $('[tabindex="' + (this.tabIndex - 1) + '"]');
                    if ($prev.length) {
                        $prev.focus();
                    } else {
                        $(':input').eq($(':input').index(this) - 1).focus();
                    }
                }
            });


            $('#credit').prop('disabled', true);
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

            $(document).on('click', '#getsubmit', function(e) {
                e.preventDefault();
                let creditamount = 0;
                let debitamount = 0;
                // let hasError = false;

                $('input[name="credit[]"]').each(function() {
                    creditamount += Number($(this).val());
                })

                $('input[name="debit[]"]').each(function() {
                    debitamount += Number($(this).val());
                })

                // Cost Center mandatory check
                // $('#main-table tr').each(function() {
                //     let $costCenterType = $(this).find('select.cost_center_type');
                //     if ($costCenterType.length) {
                //         let type = $costCenterType.val();
                //         if (!type) {
                //             $(this).find('.cost-center-error').text('Cost Center is required');
                //             hasError = true;
                //         } else {
                //             $(this).find('.cost-center-error').text('');
                //             let $target = type === 'branch' ? $(this).find('.branch-section') : $(
                //                 this).find('.project-section');
                //             if (!$target.val()) {
                //                 $(this).find('.cost-center-error').text(type === 'branch' ?
                //                     'Branch is required' : 'Project is required');
                //                 hasError = true;
                //             }
                //         }
                //     }
                // });

                // if (hasError) {
                //     alert('Please select Cost Center (Branch/Project) for all rows');
                //     return false;
                // }

                if (creditamount != debitamount) {
                    alert('Debit and Credit Amount Not Same');
                } else {
                    $('#getform').submit();
                }
            })


            function refreshSelect(eloop) {
                eloop.removeClass('changeOption');
                $('.changeOption').select2().val(null);
                $('.changeOption').select2();
                eloop.addClass('changeOption');
            }

        });

        $(document).on("input", 'input[name="debit[]"],input[name="credit[]"]', function() {
            totalAmount();
        })

        function totalAmount() {
            let creditamount = 0;
            let debitamount = 0;

            $('input[name="credit[]"]').each(function() {
                creditamount += Number($(this).val());
            })

            $('input[name="debit[]"]').each(function() {
                debitamount += Number($(this).val());
            })

            $("#creditTotal").text(creditamount);
            $("#debitTotal").text(debitamount);
            $("#remainingAlloc").text((creditamount - debitamount).toFixed(2));

        }


        function paymentTotal() {
            let total = 0;
            $('input[name="credit[]"]').each(function() {
                total += Number($(this).val());
            });
            return total;
        }


        function allocatedDr() {
            let total = 0;
            $('input[name="debit[]"]').each(function() {
                total += Number($(this).val());
            });
            return total;
        }


        function allocatedForInvoice(inv) {
            let total = 0;
            $('#main-table tr').each(function() {
                let rowInv = $(this).find('input[name="payment_invoice[]"]').val();
                if (rowInv && rowInv === inv) {
                    total += Number($(this).find('input[name="debit[]"]').val()) || 0;
                }
            });
            return total;
        }


        function remainingAlloc() {
            return paymentTotal() - allocatedDr();
        }


        let currentInvoices = [];


        function renderInvoiceOptions() {
            if (!currentInvoices.length) {
                $('#payment-options-container').html('');
                return;
            }
            let added = {};
            $('#main-table tr').each(function() {
                let inv = $(this).find('input[name="payment_invoice[]"]').val();
                if (inv) {
                    added[inv] = true;
                }
            });
            let visible = currentInvoices.filter(function(inv) {
                return !added[inv.invoice];
            });
            if (!visible.length) {
                $('#payment-options-container').html('<span class="text-muted">All bills have been allocated.</span>');
                return;
            }
            let options = '<option value="">Select Payment Invoice</option>';
            visible.forEach(function(invoice) {
                options +=
                    `<option value="${invoice.invoice}" data-amount="${invoice.amount}">${invoice.invoice} (${invoice.amount}) (${invoice.date})</option>`;
            });
            $('#payment-options-container').html(`
                <select class="form-control select2" id="payment_invoice" name="payment_invoice_select">
                    ${options}
                </select>
            `);
            $('#payment_invoice').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }


        function refreshSelectedBills() {
            let items = [];
            $('#main-table tr').each(function() {
                let inv = $(this).find('input[name="payment_invoice[]"]').val();
                let amt = Number($(this).find('input[name="debit[]"]').val()) || 0;
                if (inv && amt > 0) {
                    items.push(inv + ': ' + amt.toFixed(2));
                }
            });
            if (!items.length) {
                $('#selected-bills').hide().html('');
                return;
            }
            $('#selected-bills').show().html('<strong>Selected bills:</strong> ' + items.join(' &nbsp;|&nbsp; ') +
                ' &nbsp;—&nbsp; Total Dr: ' + allocatedDr().toFixed(2) + ' / Payment (Cr): ' + paymentTotal().toFixed(2)
            );
        }


        $(document).on('change', '#payment_invoice', function() {
            let billAmount = parseFloat($(this).find('option:selected').attr('data-amount')) || 0;
            let inv = $(this).val();
            if (!inv || billAmount <= 0) {
                return;
            }
            let effectiveDue = billAmount - allocatedForInvoice(inv);
            if (effectiveDue <= 0) {
                alert('All invoice has already been allocated.');
                $(this).val('');
                $('#debit').val('');
                return;
            }
            let fill = effectiveDue;
            if (paymentTotal() > 0) {
                let remaining = remainingAlloc();
                if (remaining <= 0) {
                    alert('Full payment amount has already been allocated. No more invoices can be added.');
                    $(this).val('');
                    $('#debit').val('');
                    return;
                }
                fill = Math.min(effectiveDue, remaining);
            }
            $('#debit').val(fill.toFixed(2));
            if (fill < effectiveDue) {
                alert('Partial payment will be applied to this invoice: ' + fill.toFixed(2) + ' (Due ' +
                    effectiveDue.toFixed(2) +
                    ') — the remaining ' + (effectiveDue - fill).toFixed(2) + ' will remain Due.');
            }
        });

        $('body').on('click', '#add_new', function() {
            let account_id = $('#account_id option:selected').val();
            let credit = $('#credit').val();
            let debit = $('#debit').val();
            let payment_invoice = $('#payment_invoice option:selected').val() == undefined ? "" : $(
                '#payment_invoice option:selected').val();


            let isDrLine = Number(debit) > 0;
            let isCrLine = Number(credit) > 0;
            if (isDrLine && paymentTotal() > 0) {

                let remaining = remainingAlloc();
                if (remaining <= 0) {
                    alert('The full credit amount has already been allocated.');
                    return false;
                }
                if (Number(debit) > remaining) {
                    debit = remaining.toFixed(2);
                    $('#debit').val(debit);
                    alert('Partial payment will be applied to the final invoice: ' + debit +
                        ' — this is the remaining amount.');
                }
            }
            if (isCrLine && allocatedDr() > 0) {

                let remainingCr = allocatedDr() - paymentTotal();
                if (remainingCr <= 0) {
                    alert('The full debit amount has already been allocated.');
                    return false;
                }
                if (Number(credit) > remainingCr) {
                    credit = remainingCr.toFixed(2);
                    $('#credit').val(credit);
                    alert('Credit amount has been adjusted to match the Debit: ' + credit +
                        ' — this is the remaining amount.');
                }
            }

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

            let is_bank = $('#account_id option:selected').attr("is_bank") == "true";

            let rowCount = $('#main-table tr').length - 1;
            let html = `<tr>

        <td>
           <div class="d-flex align-items-start gap-1 flex-wrap">
            <div class="mr-3">
              <span>${$('#account_id option:selected').text()}</span>
              <input type="hidden" value="${account_id}" name="account_id[]">
            </div>
           ${!is_bank ? `
                                                                                                                                                                                                                                                                                    <div class="mr-3">
                                                                                                                                                                                                                                                                                      <select name="cost_center_type[]" class="form-control form-control-sm cost_center_type">
                                                                                                                                                                                                                                                                                        <option value="">Select</option>
                                                                                                                                                                                                                                                                                        <option value="branch">Branch</option>
                                                                                                                                                                                                                                                                                        <option value="project">Project</option>
                                                                                                                                                                                                                                                                                      </select>
                                                                                                                                                                                                                                                                                      <span class="error text-red text-bold cost-center-error"></span>
                                                                                                                                                                                                                                                                                    </div>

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
                                                                                                                                                                                                                                                                                    </div>` : `
                                                                                                                                                                                                                                                                                      <input type="hidden" name="project_id[]"/>
                                                                                                                                                                                                                                                                                      <input type="hidden" name="branch_id[]"/>
                                                                                                                                                                                                                                                                                      <input type="hidden" name="cost_center_type[]"/>
                                                                                                                                                                                                                                                                                       <div class="mt-3 ml-3">
                                                                                                                                                                                                                                                                                          <input type="text" class="form-control" placeholder="Voucher Number" name="voucher_number[${rowCount}]"/>
                                                                                                                                                                                                                                                                                       </div>
                                                                                                                                                                                                                                                                                       <div class="mt-3">
                                                                                                                                                                                                                                                                                          <input type="date" class="form-control" placeholder="Voucher Date" name="voucher_date[${rowCount}]"/>
                                                                                                                                                                                                                                                                                       </div>
                                                                                                                                                                                                                                                                                    ` }

       </div>
     </td>
   <td>
 <input type="hidden" readonly value="${payment_invoice}" name="payment_invoice[]"> ${payment_invoice}
   </td>
   <td >
       <input class="${!debit ? 'd-none':''}" type="number" value="${debit}" name="debit[]">
   </td>
   <td>
    <input class="${!credit ? 'd-none':''}" type="number" value="${credit}" name="credit[]">
   </td>

   <td>
       <a  class="btn btn-danger remove_item" style="white-space: nowrap" href="javascript:;" title="Delete Item">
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
            $('#showamount').html('');
            totalAmount();
            refreshSelectedBills();
            if (Number(debit) > 0) {

                renderInvoiceOptions();
            } else {

                $('#account_id').select2().val(null);
                $('#payment-options-container').html('');
                currentInvoices = [];
            }

        })

        $(document).on('click', '.remove_item', function() {
            if (confirm('Are You Sure')) {
                $(this).closest('tr').remove();
                totalAmount();
                refreshSelectedBills();

                renderInvoiceOptions();
            }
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


        function getSubCat(catId) {
            $.ajax({
                url: "/admin/getSubCategory/", // path to function
                method: "GET",
                data: {
                    "_token": "{{ csrf_token() }}",
                    catId: catId
                },
                success: function(val) {
                    $("#showsubhead").html(val);
                },
                error: function() {
                    alert('Error while request..');
                }
            });
        }

        function getAccountBalance(account_id) {
            $.ajax({
                url: "/admin/getAccountBalance/", // path to function
                method: "GET",
                data: {
                    "_token": "{{ csrf_token() }}",
                    account_id: account_id
                },


                success: function(val) {
                    let totalamount = 0;
                    $.each($("input[name='amount[]']"), function() {
                        amount = Number($(this).val());
                        totalamount += amount;
                    });


                    alert(totalamount);
                    let newamount = val - totalamount
                    $("#showamount").html('<span>Cureent Balance : ' + newamount + '</span>');
                    $("#showamount").attr('data-id', newamount);
                    $("#currentBalance").val(newamount);

                },
                error: function() {
                    // alert('Error while request..');
                    alertMessage.error('Error while request..');

                }
            });
        }

        function cehckBalance(amount) {

            var reminingAmount = $("#showamount").attr('data-id');

            if (reminingAmount == undefined) {
                $("#amount").val('');
                // alert('Please select Account Name*')
                alertMessage.error('Please select Account Name*');
            }

            if (reminingAmount < parseFloat(amount)) {
                // lert('Opps !! Your desired amount of money is not in the Account...');
                alertMessage.error('Your desired amount of money is not in the Account...');

                $("#amount").val('');
            }
        }


        $(document).ready(function() {
            $('#account_id').change(function() {
                var accountId = $(this).val(); // Get the selected account ID
                // Clear previous payment options
                $('#payment-options-container').empty();
                $('#debit').val('');
                currentInvoices = [];

                if (accountId) {
                    $.ajax({
                        url: '{{ route('settings.dabit.voucher.checkBillByBill') }}', // Route to check bill-by-bill flag
                        type: 'GET',
                        data: {
                            account_id: accountId
                        },
                        success: function(response) {
                            if (response.bill_by_bill) {
                                currentInvoices = response.payment_invoices || [];
                                renderInvoiceOptions();
                            } else {
                                currentInvoices = [];
                                $('#payment-options-container').html('')
                            }
                        },
                        error: function(xhr) {
                            console.error('Failed to check bill-by-bill flag:', xhr);
                        }
                    });
                }
            });
        });
    </script>

    <script>
        $(document).on('change', "#cost_center", function() {
            var value = this.value;

            // Hide both the project and branch divs initially
            $('#project_div').hide();
            $('#branch_div').hide();

            // Reset selected options for both project and branch
            $('#project_id').val('0').trigger('change'); // trigger change event if using select2
            $('#branch_id').val('0').trigger('change'); // trigger change event if using select2

            // Show the relevant div based on the selected value
            if (value === 'project') {
                $('#project_div').show();
            } else if (value === 'branch') {
                $('#branch_div').show();
            }
        });
    </script>
@endsection
