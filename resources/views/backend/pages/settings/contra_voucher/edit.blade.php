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
                        @if (helper::roleAccess('settings.contra.voucher.index'))
                            <li class="breadcrumb-item"><a href="{{ route('settings.contra.voucher.index') }}">Contra Voucher
                                    List</a>
                            </li>
                        @endif
                        <li class="breadcrumb-item active"><span>Edit Contra Voucher</span></li>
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
                    <h3 class="card-title">Edit Contra Voucher</h3>
                    <div class="card-tools">
                        @if (helper::roleAccess('settings.contra.voucher.create'))
                            <a class="btn btn-default" href="{{ route('settings.contra.voucher.create') }}"><i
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
                <form class="needs-validation" method="POST"
                    action="{{ route('settings.contra.voucher.update', $editInfo->id) }}">
                    @csrf
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">{{ $errors->first() }}</div>
                        @endif
                        <div class="form-row">
                            <div class="col-md-4 mb-3">
                                <label>Invoice Number :</label>
                                <input class="bg-green form-control" readonly=""
                                    style="padding: 5px; font-weight : bold; width: 100%"
                                    value="{{ $editInfo->voucher_no }}">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label>Date:</label>
                                <input type="date" id="date" name="date"
                                    value="{{ old('date', $editInfo->date) }}" class="form-control" />
                                <span class=" error text-red text-bold"></span>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label>Check No:</label>
                                <input type="text" name="check_number" class="form-control" id="check_number"
                                    placeholder="Check No" value="{{ old('check_number', $editInfo->check_number ?? '') }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label>Check Date:</label>
                                <input type="date" name="check_date" class="form-control" id="check_date"
                                    value="{{ old('check_date', $editInfo->check_date ?? '') }}">
                            </div>

                        </div>
                    </div>
                    <!-- /.card-body -->
                    <div class="card-footer">

                        <table class="table table-bordered table-hover" id="show_item">
                            <thead>
                                <tr>
                                    <th colspan="8">Contra Voucher</th>
                                </tr>
                                <tr>
                                    <td width="25%"><strong>Account Name </strong></td>
                                    <td width="25%"><strong>To Account Name </strong></td>
                                    <td width="20%"><strong>Branch</strong></td>
                                    <td width="20%"><strong>Amount</strong></td>
                                    <td width="10%"><strong>Action</strong></td>
                                </tr>
                            </thead>
                            <tbody id="main-table">
                                <tr>
                                    <td>
                                        <select class="form-control select2" onchange="getAccountBalance(this.value)"
                                            id="account_id">
                                            <option selected disabled value="">--Select--</option>
                                            <x-account :setAccounts="$accounts" />
                                        </select>
                                        <span class=" error account_id_amount text-red text-bold"></span>

                                    </td>
                                    <td>
                                        <select class="form-control select2" id="to_account_id">
                                            <option selected disabled value="">--Select--</option>
                                            <x-account :setAccounts="$accounts" />
                                        </select>
                                        <span class=" error account_to_id_amount text-red text-bold"></span>
                                    </td>
                                    <td>
                                        <select class="form-control select2" id="branch_id">
                                            <option selected disabled value="">--Select Branch--</option>
                                            @foreach ($branch as $b)
                                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                                            @endforeach
                                        </select>
                                        <span class=" error text-red text-bold"></span>
                                    </td>
                                    <td>
                                        <input type="number" id="amount" class="form-control" placeholder="Amount"
                                            min="0.01" step="0.01">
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
                                            {{ $details->account->account_name ?? 'N/A' }}
                                            <input type="hidden" value="{{ $details->account_id }}" name="account_id[]">
                                        </td>
                                        <td>
                                            {{ $details->toaccount->account_name ?? 'N/A' }}
                                            <input type="hidden" value="{{ $details->to_account_id }}"
                                                name="to_account_id[]">
                                        </td>
                                        <td>
                                            {{ $details->branch->name ?? '-' }}
                                            <input type="hidden" value="{{ $details->branch_id ?? 0 }}"
                                                name="branch_id[]">
                                        </td>
                                        <td>
                                            {{ $details->amount }}
                                            <input type="hidden" value="{{ $details->amount }}" name="amount[]">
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
                                    <td class="text-right" colspan="3"><strong>Sub-Total(BDT)</strong></td>
                                    <td class="text-right"><strong>{{ $editInfo->details->sum('amount') }}</strong></td>
                                </tr>
                            </tfoot>
                        </table>
                        <div class="col-md-12 mb-3">
                            <label for="validationCustom01">Note :</label>
                            <textarea type="text" id="note" name="note" rows="5" class="form-control" placeholder="Note">{{ $editInfo->note }}</textarea>
                            <span class="error text-red text-bold"></span>
                        </div>
                        <button class="btn btn-info" type="submit"><i class="fa fa-save"></i> &nbsp;Save</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- /.col-->
    </div>


    <script>
        $('body').on('click', '#add_new', function() {
            let account_id = $('#account_id option:selected').val();
            let to_account_id = $('#to_account_id option:selected').val();
            let branch_id = $('#branch_id option:selected').val() || 0;
            let branch_name = branch_id ? $('#branch_id option:selected').text() : '-';
            let amount = parseFloat($('#amount').val());

            if (!amount || amount <= 0) {
                $('#amount').closest('td').find('.error').text(`Amount Can't Empty`);
                return false;
            } else {
                $('#amount').closest('td').find('.error').text('');
            }

            if (!account_id || !to_account_id)
                return false;

            // From আর To একই account হতে পারবে না।
            if (account_id === to_account_id) {
                alertMessage.error('From and To account cannot be the same!');
                return false;
            }

            // From account-এর balance check (overdraft হবে না)।
            // Balance getAccountBalance() AJAX থেকে আসে (.account_id_amount-এর amount attr)।
            // Balance এখনো load না হলে check skip হবে — repo Guard save-এর সময় ধরবে।
            let available = parseFloat($('.account_id_amount').attr('amount'));
            if (!isNaN(available) && amount > available) {
                alertMessage.error('Insufficient balance! Available: ' + available.toFixed(2));
                return false;
            }

            let html = `<tr>

        <td>
            <span>${$('#account_id option:selected').text()}</span>
            <input type="hidden" value="${account_id}" name="account_id[]">
        </td>
        <td>
            <span>${$('#to_account_id option:selected').text()}</span>
            <input type="hidden" value="${to_account_id}" name="to_account_id[]">
        </td>
        <td>
            <span>${branch_name}</span>
            <input type="hidden" value="${branch_id}" name="branch_id[]">
        </td>
        <td>
            <span>${amount}</span>
            <input type="hidden" value="${amount}" name="amount[]">
        </td>
        <td>
            <a class="btn btn-danger remove_item" style="white-space: nowrap" href="javascript:;" title="Delete Item">
                <i class="fa fa-trash"></i>
            </a>
        </td>
    </tr>`;
            $('#main-table').append(html);
            $('#account_id').select2().val(null);
            $('#to_account_id').select2().val(null);
            $('#branch_id').select2().val(null);
            $('#amount').val('');
            $('.account_id_amount').text('').removeAttr('amount');
        })

        // Row মুছবে — শুধু form থেকে (saved line হোক বা নতুন line হোক)।
        // DB থেকে মুছবে না; আসল delete হবে Save/Update চাপলে (repo update() পুরনো
        // details + AT মুছে form-এর line গুলো আবার insert করে)।
        // তাই Back করলে (save না করে) contra-র কোনো data হারাবে না।
        $(document).on('click', '.remove_item', function() {
            let row = $(this).closest('tr');
            Swal.fire({
                title: 'Are you sure?',
                text: 'This row will be removed.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, remove it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    row.remove();
                }
            });
        })

        $(document).on('change', '#account_id', function() {
            const self = $(this);
            const val = self.val();

            $('#to_account_id').find('option').each(function() {
                if ($(this).val() == val) {
                    $(this).attr('hidden', 'hidden');
                } else {
                    $(this).removeAttr('hidden');
                }
            });
        });

        function getAccountBalance(account_id) {
            $.ajax({
                url: "{{ route('settings.contra.checkBalance') }}", // path to function
                method: "GET",
                data: {
                    account_id: account_id
                },
                success: function(val) {
                    $('.account_id_amount').text('Balance: ' + val);
                    $('.account_id_amount').attr('amount', val);
                },
                error: function() {
                    alertMessage.error('Error while request..');

                }
            });
        }
    </script>
@endsection
