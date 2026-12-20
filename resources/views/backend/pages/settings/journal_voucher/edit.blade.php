@extends('backend.layouts.master')

@section('title')
    Settings - {{ $title }}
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
                        @if (helper::roleAccess('settings.journal.voucher.index'))
                            <li class="breadcrumb-item"><a href="{{ route('settings.journal.voucher.index') }}">Journal
                                    Voucher List</a>
                            </li>
                        @endif
                        <li class="breadcrumb-item active"><span>Edit Journal Voucher</span></li>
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
                    <h3 class="card-title">Edit Journal Voucher</h3>
                    <div class="card-tools">
                        @if (helper::roleAccess('settings.journal.voucher.create'))
                            <a class="btn btn-default" href="{{ route('settings.journal.voucher.create') }}"><i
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
                    action="{{ route('settings.journal.voucher.update', $editInfo->id) }}">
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
                                <input type="date" id="date" name="date" value="{{ $editInfo->date }}"
                                    class="form-control" />
                                <span class=" error text-red text-bold"></span>
                            </div>

                        </div>
                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer">

                        <table class="table table-bordered table-hover" id="show_item">
                            <thead>
                                <tr>
                                    <th colspan="8">Journal Voucher</th>
                                </tr>
                                <tr>
                                    <td width="45%"><strong>Account Name </strong></td>
                                    <td width="15%"><strong>Invoice</strong></td>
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
                                @foreach ($editInfo->details as $details)
                                    <tr>
                                        <td>
                                            {{ $details->account->account_name }}
                                            <input type="hidden" value="{{ $details->account_id }}" name="account_id[]">


                                            <div class="d-flex align-items-start gap-1 flex-wrap">
                                                <div class="mr-3">
                                                    <select name="cost_center_type[]"
                                                        class="form-control form-control-sm cost_center_type">
                                                        <option value="">Select</option>
                                                        <option {{ !empty($details->branch_id) ? 'selected' : '' }}
                                                            value="branch">Branch</option>
                                                        <option {{ !empty($details->project_id) ? 'selected' : '' }}
                                                            value="project">Project</option>
                                                    </select>
                                                    <span class="error text-red text-bold cost-center-error"></span>
                                                </div>

                                                <div class="{{ empty($details->branch_id) ? 'd-none' : '' }}">
                                                    <select name="branch_id[]"
                                                        class="form-control select2 form-control-sm branch-section "
                                                        style="min-width: 150px;">
                                                        <option value="">Select Branch</option>
                                                        @foreach ($branches as $branch)
                                                            <option
                                                                {{ $details->branch_id == $branch->id ? 'selected' : '' }}
                                                                value="{{ $branch->id }}">{{ $branch->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="{{ empty($details->project_id) ? 'd-none' : '' }}">
                                                    <select name="project_id[]"
                                                        class="form-control select2 form-control-sm project-section "
                                                        style="min-width: 150px;">
                                                        <option value="">Select Project</option>
                                                        @foreach ($projects as $project)
                                                            <option
                                                                {{ $details->project_id == $project->id ? 'selected' : '' }}
                                                                value="{{ $project->id }}">{{ $project->name }}</option>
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
                                            <input class="{{ $details->credit ? 'd-none' : '' }}" type="number"
                                                value="{{ $details->debit }}" name="debit[]">
                                        </td>
                                        <td>
                                            <input class="{{ $details->debit ? 'd-none' : '' }}" type="number"
                                                value="{{ $details->credit }}" name="credit[]">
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
                                    <td class="text-right" id="debitTotal"></td>
                                    <td class="text-right" id="creditTotal"></td>
                                </tr>
                            </tfoot>
                        </table>
                        <div class="col-md-12 mb-3">
                            <label for="validationCustom01">Note :</label>
                            <textarea type="text" id="note" name="note" rows="5" class="form-control" placeholder="Note">{{ $editInfo->note }}</textarea>
                            <span class="error text-red text-bold"></span>
                        </div>
                        {{-- <a href="{{ route('settings.dabit.voucher.approve', $editInfo->id) }}"
                            onclick="return confirm(`Are You Sure!`)"class="btn btn-success"><i class="fa fa-save"></i>
                            &nbsp;Approve</a> --}}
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

        }
        totalAmount();

        // [JV FIX 2026-11-30] load-এ hidden branch/project select disable রাখো (stale value submit হবে না)
        $('#main-table div.d-none select.branch-section, #main-table div.d-none select.project-section').prop('disabled',
            true);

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

            let enteredAmount = Number(debit ? debit : credit);
            if (isNaN(enteredAmount) || enteredAmount <= 0) {
                $('#credit').closest('td').find('.error').text('Amount must be greater than zero');
                $('#debit').closest('td').find('.error').text('Amount must be greater than zero');
                return false;
            }

            // [JV FIX 2026-11-30] select করা invoice-র remaining due-র বেশি amount দেওয়া যাবে না (partial amount allowed, over-allocation নয়)
            if (payment_invoice) {
                let selected = currentInvoices.find(inv => inv.invoice === payment_invoice);
                if (selected) {
                    let remaining = parseFloat(selected.amount) - allocatedForInvoice(payment_invoice);
                    if (enteredAmount > remaining + 0.01) {
                        alertMessage.error('Amount exceeds remaining due (' + remaining.toFixed(2) + ') for ' +
                            payment_invoice);
                        return false;
                    }
                }
            }

            let html = `<tr>

<td>
 <div class="d-flex align-items-start gap-1 flex-wrap">
  <div class="mr-3">
    <span>${$('#account_id option:selected').text()}</span>
    <input type="hidden" value="${account_id}" name="account_id[]">
  </div>

  <div class="mr-3">
    <select name="cost_center_type[]" class="form-control form-control-sm cost_center_type">
      <option value="">Select</option>
      <option value="branch">Branch</option>
      <option value="project">Project</option>
    </select>
     <span class="error text-red text-bold cost-center-error"></span>
  </div>

  <div class="d-none">
    <select name="branch_id[]" class="form-control select2 form-control-sm branch-section " style="min-width: 150px;" disabled>
      <option value="">Select Branch</option>
      @foreach ($branches as $branch)
        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
      @endforeach
    </select>
  </div>

  <div class="d-none">
    <select name="project_id[]" class="form-control select2 form-control-sm project-section " style="min-width: 150px;" disabled>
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
<td >
   <input class="${!debit ? 'd-none':''}" type="number" value="${debit}" name="debit[]">
</td>
<td>
<input class="${!credit ? 'd-none':''}" type="number" value="${credit}" name="credit[]">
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

            $('select[name="type"]').val('DR');
            $('#credit').prop('disabled', true).val('');
            $('#debit').prop('disabled', false).val('');
            $('#showamount').html('');
            renderInvoiceOptions();
            totalAmount();

        })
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


        $('#main-table').on('change', '.cost_center_type', function() {
            let type = $(this).val();
            let row = $(this).closest('td');

            if (type === 'branch') {
                row.find('.branch-section').closest("div").removeClass('d-none');
                row.find('.branch-section').prop('disabled', false);
                row.find('.project-section').closest("div").addClass('d-none');
                row.find('.project-section').prop('disabled', true).val('');
            } else if (type === 'project') {
                row.find('.project-section').closest("div").removeClass('d-none');
                row.find('.project-section').prop('disabled', false);
                row.find('.branch-section').closest("div").addClass('d-none');
                row.find('.branch-section').prop('disabled', true).val('');
            } else {
                row.find('.branch-section, .project-section').closest("div").addClass('d-none');
                row.find('.branch-section, .project-section').prop('disabled', true).val('');
            }
        });

        $(document).on('click', '#getsubmit', function(e) {
            e.preventDefault();
            let creditamount = 0;
            let debitamount = 0;

            $('input[name="credit[]"]').each(function() {
                creditamount += Number($(this).val());
            })

            $('input[name="debit[]"]').each(function() {
                debitamount += Number($(this).val());
            })

            // Cost Center is optional, but if a type is chosen its Branch/Project must be selected
            let costCenterError = false;
            $('#main-table tr').each(function() {
                let $type = $(this).find('select.cost_center_type');
                if ($type.length) {
                    let type = $type.val();
                    if (type) {
                        let $target = type === 'branch' ? $(this).find('.branch-section') : $(this).find(
                            '.project-section');
                        if (!$target.val()) {
                            $(this).find('.cost-center-error').text(type === 'branch' ?
                                'Branch is required' : 'Project is required');
                            costCenterError = true;
                        } else {
                            $(this).find('.cost-center-error').text('');
                        }
                    }
                }
            });

            if (costCenterError) {
                alertMessage.error('Please select Branch / Project for the lines where Cost Center is chosen');
                return false;
            }

            if (creditamount != debitamount) {
                alertMessage.error('Debit and Credit Amount Not Same');
            } else {
                $('#getform').submit();
            }
        })


        let currentInvoices = [];

        function allocatedForInvoice(inv) {
            let total = 0;
            $('#main-table tr').each(function() {
                let rowInv = $(this).find('input[name="payment_invoice[]"]').val();
                if (rowInv === inv) {
                    total += Number($(this).find('input[name="debit[]"]').val() || 0) +
                        Number($(this).find('input[name="credit[]"]').val() || 0);
                }
            });
            return total;
        }

        // dropdown rebuild করো — remaining due দেখাবে, fully allocated invoice hide করবে
        function renderInvoiceOptions() {
            if (!currentInvoices.length) {
                $('#payment-options-container').html("");
                return;
            }
            let options = '<option value="">Select Invoice</option>';
            currentInvoices.forEach(function(invoice) {
                let remaining = parseFloat(invoice.amount) - allocatedForInvoice(invoice.invoice);
                if (remaining > 0.01) {
                    options +=
                        `<option value="${invoice.invoice}" data-amount="${remaining.toFixed(2)}">${invoice.invoice} (${remaining.toFixed(2)}) ${invoice.date}</option>`;
                }
            });
            $('#payment-options-container').html(`
           <select class="form-control select2" id="payment_invoice">
               ${options}
           </select>
       `);
            $('#payment_invoice').select2({
                theme: 'bootstrap4',
                width: '100%'
            });
        }

        // [JV FIX 2026-11-30] Invoice select করলে amount auto-fill হবে (Payment/Receive Voucher-এর মতো) — user চাইলে change করতে পারবে
        $(document).on('change', '#payment_invoice', function() {
            let amount = parseFloat($(this).find('option:selected').attr('data-amount')) || 0;
            if (!amount || amount <= 0) return;
            if ($('select[name="type"]').val() === 'CR') {
                $('#credit').val(amount.toFixed(2));
            } else {
                $('#debit').val(amount.toFixed(2));
            }
        });

        $(document).on('click', '.remove_item', function() {
            let row = $(this).closest('tr');
            Swal.fire({
                title: 'Are you sure?',
                text: 'This line will be removed.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, remove it',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    row.remove();
                    totalAmount();
                    renderInvoiceOptions
                        (); // [JV FIX 2026-11-30] remove করলে freed amount আবার dropdown-এ আসবে
                }
            });
        })

        $(document).ready(function() {
            $('#account_id').change(function() {
                var accountId = $(this).val(); // Get the selected account ID

                // Clear previous payment options
                $('#payment-options-container').empty();

                if (accountId) {
                    $.ajax({
                        url: '{{ route('settings.dabit.voucher.checkBillByBill') }}', // Route to check bill-by-bill flag
                        type: 'GET',
                        data: {
                            account_id: accountId,
                            context: 'journal' // [JV FIX 2026-11-30] Journal থেকে call করলে advance DV-ও আসবে
                        },
                        success: function(response) {
                            if (response.bill_by_bill) {
                                currentInvoices = response.payment_invoices || [];
                                renderInvoiceOptions();
                            } else {
                                currentInvoices = [];
                                $('#payment-options-container').html("")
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
@endsection
